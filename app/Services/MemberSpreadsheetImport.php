<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class MemberSpreadsheetImport
{
    public function read(UploadedFile $file, string $field = 'file'): array
    {
        try {
            return $this->parse($file, $field);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([$field => 'Không đọc được tệp. Hãy lưu lại dưới dạng Excel .xlsx, .xls hoặc CSV UTF-8 rồi tải lên.']);
        }
    }

    private function parse(UploadedFile $file, string $field): array
    {
        $rows = [];
        $headers = null;
        foreach ($this->lines($file, $field) as $number => $values) {
            $values = array_map(fn ($value) => trim((string) ($value ?? '')), $values);
            if (count(array_filter($values, fn ($value) => $value !== '')) === 0) continue;
            if ($headers === null) {
                $headers = $this->headers($values, $field);
                continue;
            }
            if (count($rows) >= 5000) $this->fail($field, 'Tối đa 5.000 thành viên mỗi lần nhập.');
            $get = fn ($key) => isset($headers[$key]) ? ($values[$headers[$key]] ?? '') : '';
            $day = $get('day');
            $month = $get('month');
            $year = $get('birth_year');
            if ($get('birthday') !== '') {
                $birthday = $get('birthday');
                if (preg_match('~^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$~', $birthday, $parts)) {
                    [$day, $month, $year] = [$parts[1], $parts[2], $parts[3]];
                } elseif (preg_match('~^(\d{4})-(\d{1,2})-(\d{1,2})$~', $birthday, $parts)) {
                    [$day, $month, $year] = [$parts[3], $parts[2], $parts[1]];
                } else {
                    $this->fail($field, "Dòng {$number}: Ngày sinh cần theo dạng dd/mm/yyyy.");
                }
            }
            $gender = $this->normalize($get('gender'));
            $gender = match ($gender) {
                '', 'khac', 'unspecified', 'chuaxacdinh' => 'unspecified',
                'nam', 'male' => 'male', 'nu', 'female' => 'female',
                default => $gender,
            };
            $integer = fn ($value) => preg_match('/^\d+$/', $value) ? (int) $value : $value;
            $data = ['name' => $get('name'), 'unit' => $get('unit'), 'day' => $integer($day), 'month' => $integer($month),
                'birth_year' => $year === '' ? null : $integer($year), 'email' => $get('email') ?: null, 'gender' => $gender];
            $validator = Validator::make($data, [
                'name' => 'required|string|max:100', 'unit' => 'nullable|string|max:150',
                'day' => 'required|integer|between:1,31', 'month' => 'required|integer|between:1,12',
                'birth_year' => 'nullable|integer|between:1900,'.today()->year,
                'email' => 'nullable|email:rfc|max:254', 'gender' => ['required', Rule::in(['unspecified','male','female'])],
            ], ['required' => ':attribute không được để trống.', 'integer' => ':attribute phải là số nguyên.',
                'between' => ':attribute phải trong khoảng :min đến :max.', 'max' => ':attribute tối đa :max ký tự.',
                'email' => 'Địa chỉ email không hợp lệ.', 'in' => 'Giới tính cần là Nam, Nữ hoặc Khác.'],
                ['name' => 'Họ tên', 'unit' => 'Đơn vị', 'day' => 'Ngày', 'month' => 'Tháng',
                'birth_year' => 'Năm sinh', 'email' => 'Email', 'gender' => 'Giới tính']);
            if ($validator->fails()) $this->fail($field, "Dòng {$number}: ".$validator->errors()->first());
            if (!checkdate((int) $month, (int) $day, (int) ($data['birth_year'] ?? 2000))) {
                $this->fail($field, "Dòng {$number}: Ngày sinh không hợp lệ.");
            }
            $rows[] = array_replace($data, ['day' => (int) $day, 'month' => (int) $month,
                'birth_year' => $data['birth_year'] === null ? null : (int) $year]);
        }
        if (!$rows) $this->fail($field, 'Tệp chưa có thành viên. Điền dữ liệu bên dưới dòng tiêu đề.');
        return $rows;
    }

    private function headers(array $values, string $field): array
    {
        $aliases = [
            'hoten' => 'name', 'hovaten' => 'name', 'name' => 'name', 'fullname' => 'name',
            'donvi' => 'unit', 'unit' => 'unit', 'phongban' => 'unit',
            'ngay' => 'day', 'day' => 'day', 'thang' => 'month', 'month' => 'month',
            'namsinh' => 'birth_year', 'birthyear' => 'birth_year', 'year' => 'birth_year',
            'email' => 'email', 'emailnhanma' => 'email', 'gioitinh' => 'gender', 'gender' => 'gender',
            'ngaysinh' => 'birthday', 'birthday' => 'birthday', 'dateofbirth' => 'birthday', 'dob' => 'birthday',
        ];
        $headers = [];
        foreach ($values as $index => $value) {
            $key = $aliases[$this->normalize($value)] ?? null;
            if (!$key) continue;
            if (isset($headers[$key])) $this->fail($field, 'Tệp có cột tiêu đề trùng nhau: '.$value);
            $headers[$key] = $index;
        }
        if (!isset($headers['name']) || (!isset($headers['birthday']) && !isset($headers['day'], $headers['month']))) {
            $this->fail($field, 'Dòng tiêu đề cần có Họ tên và Ngày sinh, hoặc Họ tên, Ngày, Tháng. Bạn có thể tải tệp mẫu để điền.');
        }
        return $headers;
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii(ltrim($value, "\xEF\xBB\xBF"))));
    }

    private function lines(UploadedFile $file, string $field): \Generator
    {
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'csv') {
            $handle = fopen($path, 'r');
            try {
                $sample = fgets($handle) ?: '';
                $delimiter = ',';
                foreach ([';', "\t"] as $candidate) {
                    if (count(str_getcsv($sample, $candidate, '"', '')) > count(str_getcsv($sample, $delimiter, '"', ''))) $delimiter = $candidate;
                }
                rewind($handle);
                $number = 0;
                while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                    if (++$number > 10000) $this->fail($field, 'Tệp có quá nhiều dòng, vui lòng chia thành các tệp nhỏ hơn.');
                    yield $number => $values;
                }
            } finally { fclose($handle); }
            return;
        }
        if ($extension === 'xlsx') {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) $this->fail($field, 'Tệp Excel không hợp lệ.');
            try {
                if ($zip->numFiles > 10000) $this->fail($field, 'Tệp Excel có quá nhiều thành phần. Vui lòng chia nhỏ tệp.');
                $bytes = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) $bytes += $zip->statIndex($i)['size'];
                if ($bytes > 100 * 1024 * 1024) $this->fail($field, 'Tệp Excel quá lớn sau giải nén. Vui lòng chia nhỏ tệp.');
            } finally { $zip->close(); }
        }
        $reader = $extension === 'xls' ? new Xls() : new Xlsx();
        if (!$reader->canRead($path)) $this->fail($field, 'Nội dung không phải tệp Excel đúng định dạng.');
        $info = $reader->listWorksheetInfo($path)[0] ?? null;
        if (!$info) $this->fail($field, 'Tệp Excel chưa có trang tính.');
        if ($info['totalRows'] > 10000 || $info['totalColumns'] > 32) $this->fail($field, 'Trang tính vượt quá 10.000 dòng hoặc 32 cột. Hãy dùng tệp mẫu và tối đa 5.000 thành viên.');
        $reader->setLoadSheetsOnly($info['worksheetName']);
        $reader->setReadEmptyCells(false);
        $book = $reader->load($path);
        try {
            $sheet = $book->getSheet(0);
            for ($row = 1; $row <= $sheet->getHighestDataRow(); $row++) {
                $values = [];
                for ($column = 1; $column <= $info['totalColumns']; $column++) {
                    $cell = $sheet->getCell([$column, $row]);
                    if ($cell->isFormula()) $this->fail($field, "Dòng {$row}: Hãy dán giá trị thay cho công thức Excel.");
                    $value = $cell->getValue();
                    if (is_numeric($value) && Date::isDateTime($cell)) $value = Date::excelToDateTimeObject($value)->format('d/m/Y');
                    $values[] = $value;
                }
                yield $row => $values;
            }
        } finally { $book->disconnectWorksheets(); }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
