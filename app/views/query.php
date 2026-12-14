<?php require __DIR__.'/_hd.php'; shop_header('订单查询','query'); ?>
<div class="done">
  <h2 style="margin-bottom:14px">🔍 订单查询</h2>
  <div class="panel" style="text-align:left;max-width:520px;margin:0 auto">
    <div class="fld"><label>订单号 <span class="req">*</span></label><input type="text" id="no" placeholder="下单时的订单号" value="<?= e(get('no')) ?>"></div>
    <div class="fld"><label>查单密码</label><input type="text" id="pw" placeholder="下单时设置的查单密码（若设置了）"></div>
    <div class="fld"><label>下单邮箱（未设置查单密码时必填）</label>
      <input type="email" id="em" placeholder="下单时填写的邮箱">
      <div class="hint">用于核验身份，防止他人凭订单号查看你的卡密；已设置查单密码时只需密码</div></div>
    <button class="btn block" id="qbtn" onclick="q()">查询订单</button>
  </div>
  <div class="panel" id="res" style="text-align:left;max-width:520px;margin:16px auto 0;display:none">
    <h2>查询结果</h2><div id="resbody"></div>
  </div>
</div>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
<script>
window.CSRF='<?= csrf_token() ?>';
async function q(){
  const no=document.getElementById('no').value.trim();
  if(!no)return toast('请输入订单号',1);
  const pwVal=document.getElementById('pw').value.trim();
  const emVal=document.getElementById('em').value.trim();
  if(!pwVal && !emVal)return toast('请填写查单密码或下单邮箱',1);
  const b=document.getElementById('qbtn');b.disabled=true;
  const rb=document.getElementById('resbody');
  try{
    const r=await apiPost('/query/search',{no,pw:pwVal,email:emVal});
    document.getElementById('res').style.display='block';
    rb.innerHTML='';
    const st=Number(r.status);
    if(!r.ok){
      const sp=document.createElement('span');sp.style.color='var(--err)';sp.textContent=r.msg||'查询失败';rb.appendChild(sp);
    }else if(st===0){
      rb.textContent='⏳ '+(r.msg||'订单未支付或支付确认中，请稍后再查询。');
    }else if(st===1||st===2){
      const head=document.createElement('div');head.style.cssText='font-size:13px;margin-bottom:8px';
      head.textContent=(st===1?'⏳ 已付款，等待补发':'✅ 已发货')+' · 实付 ¥'+(r.amount||'')+' · 下单时间 '+(r.created||'');
      rb.appendChild(head);
      if(r.result){
        const box=document.createElement('div');box.className='cardbox';box.id='rres';box.style.whiteSpace='pre-wrap';box.textContent=r.result;rb.appendChild(box);
        const btn=document.createElement('button');btn.className='btn sm ghost';btn.textContent='一键复制';
        btn.addEventListener('click',function(){copyTxt(box.innerText,'已复制')});rb.appendChild(btn);
      }
      if(st===1){
        const tip=document.createElement('div');tip.className='hint';tip.textContent='自动发卡尚未全部完成（可能库存不足），店主会尽快补发，请稍后再次查询。';rb.appendChild(tip);
      }
    }else if(st===3){
      const head=document.createElement('div');head.style.cssText='color:var(--err);font-weight:700';head.textContent='订单已关闭';rb.appendChild(head);
      const tip=document.createElement('div');tip.className='hint';tip.textContent=r.msg||'如你已付款，请携带支付凭证联系店主核对。';rb.appendChild(tip);
    }else{
      rb.textContent=r.msg||'查询失败';
    }
  }catch(e){toast('查询失败，请重试',1)}
  b.disabled=false;
}
</script>
