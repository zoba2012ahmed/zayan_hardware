'use strict';
(() => {
 const form=document.querySelector('[data-post-composer]'); if(!form)return;
 const body=form.querySelector('[data-composer-description]'), count=form.querySelector('[data-description-count]');
 const cards=[...form.querySelectorAll('[data-type-card]')], picker=form.querySelector('[data-media-input]'), gallery=form.querySelector('[data-media-list]');
 let files=[];
 function countChanged(){if(count&&body)count.textContent=body.value.length.toLocaleString('ar-EG')+' / '+body.maxLength.toLocaleString('ar-EG');}
 function typeChanged(){
  const type=form.querySelector('[name="content_type"]:checked')?.value||form.querySelector('[name="content_type"]')?.value||'help_request';
  const showcase=type==='work_showcase';
  cards.forEach(c=>c.classList.toggle('is-selected',c.querySelector('input').checked));
  if(body){body.required=!showcase;body.minLength=showcase?0:10;body.maxLength=showcase?1000:10000;body.placeholder=showcase?'اكتب وصفًا مختصرًا للعمل إن أحببت...':type==='knowledge_share'?'اكتب المعلومة أو التجربة، والفحوصات والنتيجة التي وصلت إليها...':'اشرح العَرَض، والقياسات، والخطوات التي جرّبتها والنتيجة...';countChanged();}
  const button=form.querySelector('[data-publish-button]');if(button)button.textContent=showcase?'حفظ في طاولتي':'نشر المنشور';
 }
 function syncFiles(){const dt=new DataTransfer();files.forEach(f=>dt.items.add(f));picker.files=dt.files;}
 function renderFiles(){
  gallery.replaceChildren();
  files.forEach((f,i)=>{
   const card=document.createElement('article');card.className='post-composer__media-item';
   const img=document.createElement('img');img.alt='معاينة الصورة '+(i+1);const url=URL.createObjectURL(f);img.src=url;img.onload=()=>URL.revokeObjectURL(url);
   const footer=document.createElement('div');footer.className='post-composer__media-actions';
   const name=document.createElement('span');name.textContent=f.name;
   const remove=document.createElement('button');remove.type='button';remove.textContent='إزالة';remove.setAttribute('aria-label','إزالة الصورة '+(i+1));remove.addEventListener('click',()=>{files.splice(i,1);syncFiles();renderFiles();});
   footer.append(name,remove);card.append(img,footer);gallery.append(card);
  });
 }
 picker?.addEventListener('change',()=>{
  const incoming=[...picker.files];
  if(files.length+incoming.length>8){alert('الحد الأقصى 8 صور.');syncFiles();return;}
  if(incoming.some(f=>!['image/jpeg','image/png','image/webp','image/gif'].includes(f.type))){alert('اختار صور JPG أو PNG أو WEBP أو GIF فقط.');syncFiles();return;}
  if(incoming.some(f=>f.size>8*1024*1024)){alert('حجم الصورة الواحدة يجب ألا يتجاوز 8 ميجابايت.');syncFiles();return;}
  files.push(...incoming);syncFiles();renderFiles();
 });
 form.querySelectorAll('[name="content_type"]').forEach(i=>i.addEventListener('change',typeChanged));
 body?.addEventListener('input',countChanged);
 form.addEventListener('submit',e=>{
  const type=form.querySelector('[name="content_type"]:checked')?.value||form.querySelector('[name="content_type"]')?.value||'help_request';
  if(type==='work_showcase'&&files.length===0){e.preventDefault();picker?.focus();alert('أضف صورة واحدة على الأقل لطاولتك.');return;}
  if(type!=='work_showcase'&&body.value.trim().length<10){e.preventDefault();body.focus();alert('اكتب تفاصيل لا تقل عن 10 أحرف.');return;}
  const button=form.querySelector('[data-publish-button]');if(button){button.disabled=true;button.textContent='جارٍ الحفظ...';}
 });
 typeChanged();countChanged();
})();