(function(){
function boxFor(zone){var all=document.querySelectorAll('input[name="zones[]"]');for(var i=0;i<all.length;i++)if(all[i].value===zone)return all[i];return null}
function paint(){var z=document.querySelectorAll('.car-diagram .zone');for(var i=0;i<z.length;i++){var b=boxFor(z[i].getAttribute('data-zone'));z[i].classList.toggle('marked',!!(b&&b.checked))}}
document.addEventListener('click',function(e){var g=e.target.closest&&e.target.closest('.car-diagram .zone');if(!g)return;var b=boxFor(g.getAttribute('data-zone'));if(b){b.checked=!b.checked;paint()}});
document.addEventListener('change',function(e){if(e.target.name==='zones[]')paint()});
paint();
})();
