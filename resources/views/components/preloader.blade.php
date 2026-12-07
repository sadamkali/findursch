<style id="fus-preloader-css">
html.fus-lock{overflow:hidden!important}
#fus-preloader{--g:#0c5a49;--g2:#2a7263;--gold:#ffb32b;--w:clamp(150px,min(54vw,calc((100vh - 110px)/1.5)),340px);position:fixed;inset:0;z-index:2147483000;display:grid;place-items:center;overflow:hidden;padding:env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left);font-family:"Poppins","Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
#fus-preloader *{box-sizing:border-box}
@supports (height:100svh){#fus-preloader{--w:clamp(150px,min(54vw,calc((100svh - 110px)/1.5)),340px)}}
#fus-preloader.fus-done{pointer-events:none}
.fus-panel{position:absolute;left:0;right:0;height:50.3%;background:#fff;transition:transform .95s cubic-bezier(.76,0,.2,1) .4s;will-change:transform}
.fus-top{top:0}.fus-bot{bottom:0}
.fus-top::after,.fus-bot::before{content:"";position:absolute;left:0;right:0;height:3px;background:linear-gradient(90deg,transparent,var(--gold) 50%,transparent);opacity:0;transition:opacity .25s .3s}
.fus-top::after{bottom:0}.fus-bot::before{top:0}
.fus-done .fus-panel::after,.fus-done .fus-panel::before{opacity:1}
.fus-done .fus-top{transform:translateY(-101%)}
.fus-done .fus-bot{transform:translateY(101%)}
.fus-content{position:relative;z-index:2;display:flex;flex-direction:column;align-items:center;padding-top:calc(var(--w)*.2);transition:opacity .45s ease,transform .45s ease}
.fus-done .fus-content{opacity:0;transform:scale(1.1)}
.fus-stage{position:relative;width:var(--w);aspect-ratio:640/519;margin-bottom:calc(var(--w)*.27 + 12px)}
.fus-info{display:flex;flex-direction:column;align-items:center;text-align:center}
.fus-halo{position:absolute;left:50%;top:50%;width:155%;aspect-ratio:1;translate:-50% -50%;border-radius:50%;background:radial-gradient(closest-side,rgba(255,179,43,.24),rgba(12,90,73,.09) 58%,transparent 74%);opacity:0;animation:fusHalo 3.2s ease-in-out infinite;transition:opacity .8s}
.fus-go .fus-halo{opacity:1}
.fus-ring{position:absolute;left:50%;top:50%;width:132%;aspect-ratio:1;translate:-50% -50%;border-radius:50%;border:1.5px dashed rgba(12,90,73,.26);opacity:0;transition:opacity .9s .4s;animation:fusSpin 14s linear infinite}
.fus-go .fus-ring{opacity:1}
.fus-ring i{position:absolute;left:50%;border-radius:50%}
.fus-ring i:first-child{top:-6px;width:12px;height:12px;margin-left:-6px;background:var(--gold);box-shadow:0 0 16px 4px rgba(255,179,43,.65)}
.fus-ring i:last-child{bottom:-4.5px;width:9px;height:9px;margin-left:-4.5px;background:var(--g)}
.fus-logo{position:absolute;inset:0;animation:fusFloat 3.4s ease-in-out 2.4s infinite}
.fus-logo img{position:absolute;inset:0;width:100%;height:100%;opacity:0;user-select:none;-webkit-user-drag:none;pointer-events:none;will-change:transform,opacity}
.fus-logo .l-bookl{transform-origin:51% 92%}
.fus-logo .l-bookr{transform-origin:52.5% 92%}
.fus-logo .l-tassel{transform-origin:81% 26.5%}
.fus-logo .l-flag{transform-origin:53% 38%}
.fus-go .l-base{animation:fusBase 1.2s cubic-bezier(.22,.9,.25,1) .15s both}
.fus-go .l-bookl{animation:fusBookL .85s cubic-bezier(.34,1.56,.64,1) 1s both}
.fus-go .l-bookr{animation:fusBookR .85s cubic-bezier(.34,1.56,.64,1) 1.08s both}
.fus-go .l-tassel{animation:fusTasselIn .9s cubic-bezier(.34,1.56,.64,1) 1.3s both,fusSwing 2.8s ease-in-out 2.3s infinite}
.fus-go .l-flag{animation:fusFlagIn .6s cubic-bezier(.34,1.56,.64,1) 1.5s both,fusWave 1.4s ease-in-out 2.15s infinite}
.fus-shine{position:absolute;inset:0;pointer-events:none;opacity:0;-webkit-mask:var(--m) center/100% 100% no-repeat;mask:var(--m) center/100% 100% no-repeat;background:linear-gradient(115deg,transparent 38%,rgba(255,255,255,.75) 50%,transparent 62%) 100% 0/300% 100% no-repeat}
.fus-go .fus-shine{animation:fusShine 2.8s ease-in-out 2s infinite}
.fus-spark{position:absolute;inset:0;pointer-events:none}
.fus-spark s{position:absolute;bottom:8%;left:var(--x);width:var(--s);height:var(--s);border-radius:50%;background:var(--c);opacity:0;text-decoration:none}
.fus-go .fus-spark s{animation:fusRise var(--d) ease-out var(--t) infinite}
.fus-brand{display:flex;font-weight:800;font-size:calc(var(--w)*.125);letter-spacing:.02em;line-height:1;color:var(--g)}
.fus-brand span{display:inline-block;opacity:0}
.fus-brand .u{color:var(--gold)}
.fus-go .fus-brand span{animation:fusLetter .55s cubic-bezier(.2,.9,.3,1.3) calc(1.5s + var(--i)*.06s) both}
.fus-msg{margin-top:10px;min-height:1.4em;font-size:clamp(11px,calc(var(--w)*.048),14.5px);font-weight:500;letter-spacing:.04em;color:rgba(12,90,73,.72);transition:opacity .25s,transform .25s}
.fus-msg.sw{opacity:0;transform:translateY(4px)}
.fus-bar{position:relative;width:calc(var(--w)*.9);height:clamp(5px,calc(var(--w)*.02),7px);margin-top:calc(var(--w)*.06 + 4px);border-radius:99px;background:rgba(12,90,73,.12);overflow:hidden}
.fus-bar span{position:absolute;inset:0;border-radius:inherit;transform-origin:left center;transform:scaleX(0);background:linear-gradient(90deg,var(--g),var(--g2) 55%,var(--gold))}
.fus-bar span::after{content:"";position:absolute;inset:0;background:linear-gradient(100deg,transparent 30%,rgba(255,255,255,.55) 50%,transparent 70%) -120% 0/60% 100% no-repeat;animation:fusBarShine 1.4s linear infinite}
.fus-pct{margin-top:9px;font-size:clamp(11px,calc(var(--w)*.04),13px);font-weight:700;letter-spacing:.08em;color:var(--g);font-variant-numeric:tabular-nums}
@media (min-width:1800px){#fus-preloader{--w:clamp(150px,min(54vw,calc((100vh - 110px)/1.5)),420px)}}
@media (orientation:landscape) and (max-height:520px){
 #fus-preloader{--w:clamp(110px,min(34vw,calc((100vh - 30px)/1.36)),260px)}
 @supports (height:100svh){#fus-preloader{--w:clamp(110px,min(34vw,calc((100svh - 30px)/1.36)),260px)}}
 .fus-content{flex-direction:row;padding-top:0;gap:calc(var(--w)*.42)}
 .fus-stage{margin-bottom:0}
 .fus-info{align-items:flex-start;text-align:left}
 .fus-brand{font-size:calc(var(--w)*.15)}
 .fus-bar{width:calc(var(--w)*1.05)}
}
@media (max-width:340px){.fus-ring{border-width:1px}.fus-ring i:first-child{width:9px;height:9px;margin-left:-4.5px;top:-4.5px}}
@keyframes fusBase{0%{opacity:0;clip-path:inset(100% 0 0 0);transform:translateY(22px) scale(.92)}55%{opacity:1}100%{opacity:1;clip-path:inset(0 0 0 0);transform:none}}
@keyframes fusBookL{0%{opacity:0;transform:rotate(20deg) scale(.55)}100%{opacity:1;transform:none}}
@keyframes fusBookR{0%{opacity:0;transform:rotate(-20deg) scale(.55)}100%{opacity:1;transform:none}}
@keyframes fusTasselIn{0%{opacity:0;transform:rotate(-75deg)}100%{opacity:1;transform:rotate(0)}}
@keyframes fusSwing{0%,100%{transform:rotate(0)}25%{transform:rotate(-5deg)}75%{transform:rotate(5deg)}}
@keyframes fusFlagIn{0%{opacity:0;transform:scaleX(0)}100%{opacity:1;transform:scaleX(1)}}
@keyframes fusWave{0%,100%{transform:skewY(0) scaleX(1)}25%{transform:skewY(-5deg) scaleX(.93)}75%{transform:skewY(5deg) scaleX(1.05)}}
@keyframes fusShine{0%{background-position:100% 0;opacity:1}60%,100%{background-position:0 0;opacity:1}}
@keyframes fusHalo{0%,100%{transform:scale(.92)}50%{transform:scale(1.08)}}
@keyframes fusSpin{to{transform:rotate(360deg)}}
@keyframes fusFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
@keyframes fusRise{0%{opacity:0;transform:translateY(0) scale(.6)}15%{opacity:.95}100%{opacity:0;transform:translateY(calc(var(--w)*-.5)) scale(1.1)}}
@keyframes fusLetter{0%{opacity:0;transform:translateY(16px) scale(.8)}100%{opacity:1;transform:none}}
@keyframes fusBarShine{to{background-position:220% 0}}
@media (prefers-reduced-motion:reduce){
 .fus-ring,.fus-halo,.fus-logo,.fus-spark,.fus-shine{animation:none!important}
 .fus-go .l-tassel,.fus-go .l-flag{animation:fusFade .4s both!important}
 .fus-go .l-base,.fus-go .l-bookl,.fus-go .l-bookr{animation:fusFade .4s both!important}
 .fus-go .fus-brand span{animation:fusFade .4s both!important}
 .fus-spark{display:none}
 @keyframes fusFade{from{opacity:0}to{opacity:1}}
}
</style>
<noscript><style>#fus-preloader{display:none!important}</style></noscript>
<div id="fus-preloader" role="status" aria-live="polite" aria-label="Loading FindURSCH">
 <div class="fus-panel fus-top"></div>
 <div class="fus-panel fus-bot"></div>
 <div class="fus-content">
  <div class="fus-stage">
   <span class="fus-halo"></span>
   <span class="fus-ring"><i></i><i></i></span>
   <div class="fus-spark" aria-hidden="true">
    <s style="--x:14%;--s:6px;--c:#ffb32b;--d:3.6s;--t:1.8s"></s>
    <s style="--x:28%;--s:4px;--c:#0c5a49;--d:4.2s;--t:2.6s"></s>
    <s style="--x:42%;--s:5px;--c:#ffb32b;--d:3.9s;--t:3.2s"></s>
    <s style="--x:58%;--s:7px;--c:#ffb32b;--d:4.4s;--t:2.1s"></s>
    <s style="--x:72%;--s:4px;--c:#2a7263;--d:3.8s;--t:3.7s"></s>
    <s style="--x:86%;--s:6px;--c:#ffb32b;--d:4.1s;--t:2.9s"></s>
   </div>
   <div class="fus-logo" style="--m:url('{{ asset('images/preloader/base.webp') }}?v=20261207-2')" aria-hidden="true">
    <img class="l-base" src="{{ asset('images/preloader/base.webp') }}?v=20261207-2" alt="" decoding="async">
    <img class="l-bookl" src="{{ asset('images/preloader/bookl.webp') }}?v=20261207-2" alt="" decoding="async">
    <img class="l-bookr" src="{{ asset('images/preloader/bookr.webp') }}?v=20261207-2" alt="" decoding="async">
    <img class="l-tassel" src="{{ asset('images/preloader/tassel.webp') }}?v=20261207-2" alt="" decoding="async">
    <img class="l-flag" src="{{ asset('images/preloader/flag.webp') }}?v=20261207-2" alt="" decoding="async">
    <span class="fus-shine"></span>
   </div>
  </div>
  <div class="fus-info">
   <div class="fus-brand" aria-hidden="true"><span style="--i:0">F</span><span style="--i:1">i</span><span style="--i:2">n</span><span style="--i:3">d</span><span class="u" style="--i:4">U</span><span class="u" style="--i:5">R</span><span style="--i:6">S</span><span style="--i:7">C</span><span style="--i:8">H</span></div>
   <div class="fus-msg">Finding schools across Uganda…</div>
   <div class="fus-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span></span></div>
   <div class="fus-pct">0%</div>
  </div>
 </div>
</div>
<script>
(function(){
 var el=document.getElementById('fus-preloader');
 if(!el)return;
 var MIN_MS=2200,MAX_MS=9000,ONCE=false;
 var root=document.documentElement;
 try{if(ONCE&&sessionStorage.getItem('fus_preloader_seen')){el.remove();return;}}catch(e){}
 if(window.__fusDone){el.remove();return;}
 if(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)MIN_MS=700;
 root.classList.add('fus-lock');
 var pctEl=el.querySelector('.fus-pct'),fill=el.querySelector('.fus-bar span'),bar=el.querySelector('.fus-bar'),msg=el.querySelector('.fus-msg');
 var msgs=[[0,'Finding schools across Uganda…'],[35,'Loading districts & regions…'],[72,'Getting things ready…']];
 var cur=0;
 function setMsg(txt){if(msg.textContent===txt)return;msg.classList.add('sw');setTimeout(function(){msg.textContent=txt;msg.classList.remove('sw');},220);}
 var imgs=[].slice.call(el.querySelectorAll('img'));
 var started=false;
 function go(){if(started)return;started=true;el.classList.add('fus-go');}
 Promise.race([
  Promise.all(imgs.map(function(i){return i.decode?i.decode().catch(function(){}):Promise.resolve();})),
  new Promise(function(r){setTimeout(r,1500);})
 ]).then(go);
 var t0=performance.now(),last=t0,p=0,loaded=document.readyState==='complete',finished=false;
 window.addEventListener('load',function(){loaded=true;});
 function finish(){
  if(finished)return;finished=true;setMsg('Welcome to FindURSCH');
  try{if(ONCE)sessionStorage.setItem('fus_preloader_seen','1');}catch(e){}
  setTimeout(function(){el.classList.add('fus-done');root.classList.remove('fus-lock');},420);
  setTimeout(remove,1900);
 }
 function remove(){window.__fusDone=true;if(el.parentNode)el.parentNode.removeChild(el);root.classList.remove('fus-lock');try{window.dispatchEvent(new Event('fus:preloader:done'));}catch(e){}}
 function frame(now){
  if(finished)return;
  var t=now-t0,dt=Math.min(now-last,100);last=now;
  if(t>MAX_MS)loaded=true;
  var target,tau=240;
  if(loaded){target=t>=MIN_MS?100:Math.min(100,100*t/MIN_MS);if(t>=MIN_MS)tau=90;}
  else target=Math.min(90,90*(1-Math.exp(-t/1100)));
  if(target>p)p+=(target-p)*(1-Math.exp(-dt/tau));
  if(p>=99.4)p=100;
  var v=Math.round(p);
  pctEl.textContent=v+'%';fill.style.transform='scaleX('+(p/100)+')';bar.setAttribute('aria-valuenow',v);
  for(var i=msgs.length-1;i>=0;i--){if(v>=msgs[i][0]){if(i!==cur){cur=i;setMsg(msgs[i][1]);}break;}}
  if(p>=100){finish();return;}
  requestAnimationFrame(frame);
 }
 requestAnimationFrame(frame);
 setTimeout(function(){if(!finished){el.classList.add('fus-done');setTimeout(remove,1200);finished=true;}},MAX_MS+3000);
 window.addEventListener('pageshow',function(e){if(e.persisted)remove();});
})();
</script>