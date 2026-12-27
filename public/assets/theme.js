(function(){
var k='artify-theme',h=document.documentElement,v=null;
try{v=localStorage.getItem(k)}catch(e){}
if(v==='dark')h.classList.add('dark');
document.addEventListener('DOMContentLoaded',function(){
var b=document.createElement('button');b.type='button';b.className='theme-toggle secondary';
function label(){b.textContent=h.classList.contains('dark')?'Light mode':'Dark mode'}
b.onclick=function(){h.classList.toggle('dark');try{localStorage.setItem(k,h.classList.contains('dark')?'dark':'light')}catch(e){}label()};
label();var top=document.querySelector('.workspace>header');
if(top)top.appendChild(b);else{b.className+=' floating';document.body.appendChild(b)}
});
})();
