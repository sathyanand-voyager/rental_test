(function(){var names=['extra_km_charge','late_charge','fuel_charge','damage_charge','other_charge'],out=document.getElementById('charge-total');
function sum(){var t=0;names.forEach(function(n){var i=document.querySelector('[name='+n+']');if(i)t+=parseFloat(i.value)||0;});out.textContent=t.toFixed(3);}
document.addEventListener('input',sum);sum();})();
