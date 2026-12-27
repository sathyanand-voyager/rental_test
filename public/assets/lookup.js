(function(){
var timer;
document.addEventListener('input',function(e){
var box=e.target;if(!box.classList||!box.classList.contains('ref-find'))return;
var select=box.previousElementSibling;clearTimeout(timer);
timer=setTimeout(function(){
var q=box.value;
fetch('index.php?page=lookup&t='+encodeURIComponent(box.getAttribute('data-target'))+'&q='+encodeURIComponent(q),{credentials:'same-origin'})
.then(function(r){return r.ok?r.json():Promise.reject()})
.then(function(rows){
if(box.value!==q)return;
var chosen=select.value,keep=chosen?select.options[select.selectedIndex]:null;
while(select.options.length>1)select.remove(1);
rows.forEach(function(x){select.add(new Option(x.label,x.id))});
if(keep){if(!rows.some(function(x){return String(x.id)===chosen}))select.add(keep);select.value=chosen}
}).catch(function(){});
},250);
});
})();
