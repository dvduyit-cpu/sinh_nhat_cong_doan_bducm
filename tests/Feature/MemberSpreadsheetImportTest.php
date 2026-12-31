<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Tests\TestCase;

class MemberSpreadsheetImportTest extends TestCase
{
    use RefreshDatabase;

    private function spreadsheet(array $rows, string $extension = 'xlsx', bool $dateCell = false): UploadedFile
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->fromArray($rows);
        if ($dateCell) $book->getActiveSheet()->getStyle('B2')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $path = tempnam(sys_get_temp_dir(), 'member-import-');
        try {
            $writer = $extension === 'xls' ? new Xls($book) : new Xlsx($book);
            $writer->save($path);
            return UploadedFile::fake()->createWithContent('members.'.$extension, file_get_contents($path));
        } finally { $book->disconnectWorksheets(); unlink($path); }
    }

    public function test_admin_can_import_xlsx_with_email_year_and_gender_without_duplicates(): void
    {
        $file = $this->spreadsheet([
            ['Họ tên', 'Đơn vị', 'Ngày', 'Tháng', 'Năm sinh', 'Email', 'Giới tính'],
            ['Nguyễn An', 'Đào tạo', 30, 12, 1990, 'an@example.test', 'Nữ'],
        ]);
        $this->post('/admin/import', ['file' => $file])->assertRedirect('/admin');
        $this->assertDatabaseCount('members', 0);
        $this->withSession(['admin' => true])->post('/admin/import', ['file' => $file])
            ->assertSessionHasNoErrors()->assertRedirect('/admin?section=members');
        $this->assertDatabaseHas('members', ['name' => 'Nguyễn An', 'day' => 30, 'month' => 12,
            'birth_year' => 1990, 'email' => 'an@example.test', 'gender' => 'female', 'active' => true]);
        $member = Member::firstOrFail();
        $member->update(['email' => 'changed@example.test']);
        $this->post('/admin/import', ['file' => $file])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('members', 1);
        $this->assertSame('changed@example.test', $member->fresh()->email);
    }

    public function test_xls_supports_excel_date_cells_and_optional_columns(): void
    {
        $file = $this->spreadsheet([
            ['Họ tên', 'Ngày sinh'], ['Nguyễn Bình', Date::PHPToExcel(new \DateTime('1992-02-29'))],
        ], 'xls', true);
        $this->withSession(['admin' => true])->post('/admin/import', ['file' => $file])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('members', ['name' => 'Nguyễn Bình', 'day' => 29, 'month' => 2, 'birth_year' => 1992, 'email' => null]);
    }

    public function test_invalid_rows_are_reported_without_importing_other_rows(): void
    {
        $this->withSession(['admin' => true]);
        $file = $this->spreadsheet([
            ['Họ tên', 'Ngày sinh', 'Email'], ['Valid', '31/12/1990', 'valid@example.test'], ['Invalid', '31/02/1990', 'invalid@example.test'],
        ]);
        $this->post('/admin/import', ['file' => $file])->assertSessionHasErrors('file');
        $this->assertStringContainsString('Dòng 3', session('errors')->first('file'));
        $this->assertDatabaseCount('members', 0);
        $file = $this->spreadsheet([['Họ tên', 'Ngày', 'Tháng', 'Email'], ['Bad email', 1, 1, 'bad-address']]);
        $this->post('/admin/import', ['file' => $file])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('members', 0);
    }

    public function test_import_rejects_wrong_headers_corrupt_workbooks_and_formulas(): void
    {
        $this->withSession(['admin' => true]);
        foreach ([
            $this->spreadsheet([['Unknown'], ['Nobody']]),
            UploadedFile::fake()->createWithContent('broken.xlsx', '<html>not an Excel file</html>'),
            $this->spreadsheet([['Họ tên', 'Ngày', 'Tháng'], ['=1+1', 1, 1]]),
        ] as $file) $this->post('/admin/import', ['file' => $file])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('members', 0);
    }

    public function test_csv_with_bom_and_semicolon_can_be_imported_with_the_new_form(): void
    {
        $file = UploadedFile::fake()->createWithContent('members.csv', "\xEF\xBB\xBFHọ tên;Ngày sinh;Email\nCSV Person;02/03/1990;csv@example.test\n");
        $this->withSession(['admin' => true])->post('/admin/import', ['file' => $file])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('members', ['name' => 'CSV Person', 'day' => 2, 'month' => 3, 'birth_year' => 1990, 'email' => 'csv@example.test']);
    }

    public function test_downloadable_excel_template_can_be_imported(): void
    {
        $file = UploadedFile::fake()->createWithContent('template.xlsx', file_get_contents(public_path('mau-thanh-vien.xlsx')));
        $this->withSession(['admin' => true])->post('/admin/import', ['file' => $file])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('members', 2);
    }
}
