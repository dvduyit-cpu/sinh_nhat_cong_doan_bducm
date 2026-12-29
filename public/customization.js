(() => {
  const form = document.querySelector('#design-form');
  if (!form) return;
  const preview = document.querySelector('#style-preview');
  const fonts = {vietnam:"'Be Vietnam Pro',sans-serif",serif:"Georgia,'Times New Roman',serif",arial:'Arial,sans-serif',system:'system-ui,sans-serif'};
  const update = () => {
    const values = new FormData(form);
    const vars = {primary:'primary',accent:'accent',background:'background',surface:'surface',text_color:'text',spacing:'gap',radius:'radius',font_size:'size'};
    Object.entries(vars).forEach(([key,variable]) => preview.style.setProperty('--site-'+variable,values.get(key)+(['spacing','radius','font_size'].includes(key)?'px':'')));
    preview.style.setProperty('--site-font',fonts[values.get('font')]);
    preview.querySelector('[data-preview-name]').textContent=values.get('site_name');
    form.querySelectorAll('input[type=range]').forEach(input=>input.previousElementSibling.textContent=input.value+' px');
  };
  form.addEventListener('input',update);
  update();
  document.querySelector('#copy-search').addEventListener('input',event=>{
    const query=event.target.value.toLocaleLowerCase('vi');
    form.querySelectorAll('.copy-field').forEach(field=>{field.hidden=!(field.textContent+' '+field.querySelector('textarea').value).toLocaleLowerCase('vi').includes(query);});
  });
  let dirty=false;
  form.addEventListener('input',()=>dirty=true);
  form.addEventListener('submit',()=>{dirty=false;form.querySelectorAll('.copy-field').forEach(field=>{field.hidden=false;field.open=true;});});
  window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
})();
