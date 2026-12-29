(() => {
  document.querySelectorAll('.admin-table').forEach(table=>{const headers=[...table.querySelectorAll('thead th')].map(th=>th.textContent);table.querySelectorAll('tbody tr').forEach(row=>row.querySelectorAll('td').forEach((cell,index)=>{if(!cell.hasAttribute('colspan'))cell.dataset.label=headers[index]||'';}));});
  document.querySelectorAll('[data-dialog-open]').forEach(button=>button.addEventListener('click',()=>document.getElementById(button.dataset.dialogOpen)?.showModal()));
  document.querySelectorAll('[data-dialog-close]').forEach(button=>button.addEventListener('click',()=>button.closest('dialog')?.close()));
  document.querySelectorAll('.admin-dialog').forEach(dialog=>dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}}));
  document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!confirm(form.dataset.confirm))event.preventDefault();}));
  const toggle=document.querySelector('.admin-menu-toggle'),backdrop=document.querySelector('.admin-sidebar-backdrop');
  function menu(open){document.body.classList.toggle('admin-menu-open',open);toggle?.setAttribute('aria-expanded',String(open));if(backdrop)backdrop.hidden=!open;}
  toggle?.addEventListener('click',()=>menu(!document.body.classList.contains('admin-menu-open')));
  backdrop?.addEventListener('click',()=>menu(false));
  document.addEventListener('keydown',event=>{if(event.key==='Escape')menu(false);});
  document.querySelectorAll('.admin-sidebar a').forEach(link=>link.addEventListener('click',()=>menu(false)));
  const invalidDialog=document.querySelector('[data-reopen-dialog]');
  if(invalidDialog)document.getElementById(invalidDialog.dataset.reopenDialog)?.showModal();
})();
