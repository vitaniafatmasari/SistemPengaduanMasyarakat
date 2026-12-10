'use strict';
const menu=document.querySelector('.menu-btn');
menu?.addEventListener('click',()=>{const nav=document.querySelector('#main-nav');const open=nav?.classList.toggle('open');menu.setAttribute('aria-expanded',String(!!open));});
document.querySelector('[data-copy]')?.addEventListener('click',async e=>{const result=document.querySelector('#copy-result');try{await navigator.clipboard.writeText(e.currentTarget.dataset.copy);result.textContent='Nomor tiket disalin.';}catch{result.textContent='Silakan pilih dan salin nomor tiket secara manual.';}});
document.querySelector('#foto')?.addEventListener('change',e=>{const f=e.target.files[0];const result=document.querySelector('#file-error');result.textContent='';if(f&&(!['image/jpeg','image/png','image/webp'].includes(f.type)||f.size>2097152)){result.textContent='Pilih JPG, PNG, atau WebP maksimal 2 MB.';e.target.value='';}});
document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',()=>{const button=form.querySelector('button[type="submit"],button:not([type])');if(button){button.disabled=true;button.dataset.original=button.textContent;button.textContent='Memproses…';}}));
