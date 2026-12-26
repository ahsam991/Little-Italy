// Landing page: plays one example shift across the day strip.
(function(){
 var box=document.getElementById('demo');
 if(!box||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 function $(i){return document.getElementById(i);}
 var log=$('demoLog'),items=[].slice.call(log.children),at=[540,762,1020],t=510,hold=0,seen=true;
 function pct(m){return Math.max(0,Math.min(100,(m-480)/600*100));}
 function frame(){
  if(!seen||document.hidden)return;
  if(t>=1050){if(++hold<40)return;t=510;hold=0;}
  t+=3;
  var time=String(Math.floor(t/60)).padStart(2,'0')+':'+String(t%60).padStart(2,'0'),onBreak=t>=762&&t<792;
  $('demoTime').textContent=time;$('demoNow').style.left=pct(t)+'%';
  $('demoWork').style.width=Math.max(0,pct(Math.min(t,1020))-10)+'%';
  $('demoBreak').style.width=Math.max(0,pct(Math.min(t,792))-pct(762))+'%';
  $('demoState').textContent=t<540?'Not clocked in':onBreak?'On break':t>=1020?'Shift finished':'Working';
  items.forEach(function(li,i){li.hidden=t<at[i];});
 }
 if(window.IntersectionObserver)new IntersectionObserver(function(e){seen=e[0].isIntersecting;}).observe(box);
 setInterval(frame,60);
})();
