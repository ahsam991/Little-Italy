document.addEventListener('DOMContentLoaded',function(){
 var calm=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 function buzz(p){try{if(navigator.vibrate)navigator.vibrate(p);}catch(e){}}
 // Drawer: menu button, "More" tab, scrim, Escape and swipe left.
 var s=document.getElementById('sidebar'),scrim=document.getElementById('scrim');
 if(s){var setMenu=function(on){s.classList.toggle('open',on);if(scrim)scrim.hidden=!on;};
  var openers=document.querySelectorAll('#menuBtn,[data-menu]');
  openers.forEach(function(o){o.addEventListener('click',function(){setMenu(true);});});
  ['menuClose','scrim'].forEach(function(id){var el=document.getElementById(id);if(el)el.addEventListener('click',function(){setMenu(false);});});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')setMenu(false);});
  var x0=null,dx=0;
  s.addEventListener('touchstart',function(e){x0=e.touches[0].clientX;dx=0;},{passive:true});
  s.addEventListener('touchmove',function(e){if(x0===null)return;dx=Math.min(0,e.touches[0].clientX-x0);if(dx<-8){s.classList.add('dragging');s.style.transform='translateX('+dx+'px)';}},{passive:true});
  s.addEventListener('touchend',function(){s.classList.remove('dragging');s.style.transform='';if(dx<-70)setMenu(false);x0=null;});}
 // Touch ripple
 document.addEventListener('pointerdown',function(e){
  var t=e.target.closest&&e.target.closest('.btn,.tabbar a,.tabbar button,.sidebar a,a.stat');if(!t||calm)return;
  var r=t.getBoundingClientRect(),d=Math.max(r.width,r.height)*2,i=document.createElement('span');
  i.className='ripple';i.style.cssText='width:'+d+'px;height:'+d+'px;left:'+(e.clientX-r.left-d/2)+'px;top:'+(e.clientY-r.top-d/2)+'px';
  t.appendChild(i);setTimeout(function(){i.remove();},600);});
 // Hold to clock in/out, so a pocket tap never records time. Keyboard users press Enter as usual.
 document.querySelectorAll('[data-hold]').forEach(function(btn){
  var timer=null,label=btn.querySelector('span');btn.classList.add('btn-hold');if(label)label.textContent=btn.dataset.hold;
  function cancel(){clearTimeout(timer);timer=null;btn.classList.remove('holding');}
  btn.addEventListener('pointerdown',function(e){if(e.button)return;btn.classList.add('holding');buzz(10);
   timer=setTimeout(function(){cancel();buzz([30,40,30]);btn.form.requestSubmit(btn);},700);});
  ['pointerup','pointerleave','pointercancel'].forEach(function(n){btn.addEventListener(n,cancel);});
  btn.addEventListener('click',function(e){if(e.detail>0)e.preventDefault();});
  btn.addEventListener('contextmenu',function(e){e.preventDefault();});});
 // Wide tables turn into cards on phones
 document.querySelectorAll('.table-wrap table').forEach(function(t){
  var h=[].map.call(t.querySelectorAll('thead th'),function(th){return th.textContent.trim();});if(!h.length)return;
  t.querySelectorAll('tbody tr').forEach(function(tr){if(tr.cells.length===h.length)[].forEach.call(tr.cells,function(td,i){td.setAttribute('data-label',h[i]);});});
  t.classList.add('stack');});
 // Numbers count up once
 if(!calm)document.querySelectorAll('[data-count]').forEach(function(el){
  var n=el.textContent.trim();if(!/^\d+$/.test(n)||n==='0')return;var t0=null;
  requestAnimationFrame(function step(t){t0=t0||t;var k=Math.min(1,(t-t0)/700);el.textContent=Math.round(n*(1-Math.pow(1-k,3)));if(k<1)requestAnimationFrame(step);});});
 // Live elapsed timer on attendance card
 var timer=document.querySelector('[data-timer-since]'),elapsed=document.getElementById('attElapsed');
 if(timer&&elapsed){var since=new Date(timer.getAttribute('data-timer-since').replace(' ','T')).getTime();
  var now=timer.getAttribute('data-now'),skew=now?new Date(now.replace(' ','T')).getTime()-Date.now():0;
  var tick=function(){var mins=Math.max(0,Math.floor((Date.now()+skew-since)/60000));elapsed.textContent=Math.floor(mins/60)+'h '+String(mins%60).padStart(2,'0')+'m';
   var dial=elapsed.closest('.dial'),goal=+timer.getAttribute('data-target');if(dial&&goal&&!/break/.test(elapsed.parentNode.textContent))dial.style.setProperty('--p',Math.min(100,mins/goal*100));};
  tick();setInterval(tick,20000);}
 // Geolocation: check distance + fill hidden fields before clock in/out
 var panel=document.getElementById('locationPanel'),result=document.getElementById('locationResult');
 function hav(lat1,lng1,lat2,lng2){var r=6371000,dLa=(lat2-lat1)*Math.PI/180,dLn=(lng2-lng1)*Math.PI/180;
  var a=Math.sin(dLa/2)*Math.sin(dLa/2)+Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLn/2)*Math.sin(dLn/2);
  return Math.round(2*r*Math.asin(Math.min(1,Math.sqrt(a))));}
 function getLocation(cb){
  if(!navigator.geolocation){if(result)result.textContent='Location is not available on this device/browser.';cb(false);return;}
  if(result)result.textContent='Checking your location…';
  navigator.geolocation.getCurrentPosition(function(pos){
   var lat=pos.coords.latitude,lng=pos.coords.longitude,acc=Math.round(pos.coords.accuracy||0);
   var la=document.getElementById('gpsLat'),ln=document.getElementById('gpsLng'),ac=document.getElementById('gpsAcc');
   if(la)la.value=lat; if(ln)ln.value=lng; if(ac)ac.value=acc;
   if(panel&&result){var d=hav(lat,lng,parseFloat(panel.dataset.branchLat),parseFloat(panel.dataset.branchLng)),rad=parseInt(panel.dataset.radius,10);
    result.innerHTML=d<=rad?'<span class="inside">✓ Inside — '+d+' m from branch</span> (GPS ±'+acc+' m)'
                            :'<span class="outside">✕ Outside — '+d+' m from branch</span> (allowed '+rad+' m, GPS ±'+acc+' m)';}
   cb(true);
  },function(err){
   if(result)result.textContent=err.code===1?'Location permission denied. Allow location for this site, then try again. (GPS needs HTTPS.)':'Could not get your location. Move near a window/outside and try again.';
   cb(false);
  },{enableHighAccuracy:true,timeout:15000,maximumAge:30000});
 }
 var checkBtn=document.getElementById('checkLocationBtn');
 if(checkBtn)checkBtn.addEventListener('click',function(){getLocation(function(){});});
 var form=document.getElementById('clockForm');
 if(form){form.addEventListener('submit',function(e){
   var btn=e.submitter;
   if(btn&&btn.dataset.needsGps==='1'&&!document.getElementById('gpsLat').value){
    e.preventDefault();
    getLocation(function(ok){if(ok){var h=document.createElement('input');h.type='hidden';h.name='action';h.value=btn.value;form.appendChild(h);form.submit();}
     else if(result)result.textContent+=' Clock in/out needs your location at this branch.';});
   }});}
});
