(() => {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const state = { csrf: '', user: null, accounts: [], categories: [], transactions: [], budgets: [], recurringBills: [] };
  const money = (minor) => new Intl.NumberFormat('en-ZA',{style:'currency',currency:'ZAR'}).format((Number(minor)||0)/100);
  const esc = (value) => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const today = () => new Date().toLocaleDateString('en-CA');
  async function request(url, options={}) {
    const response = await fetch(url,{credentials:'same-origin',...options,headers:{'Accept':'application/json',...(options.body?{'Content-Type':'application/json'}:{}),...(options.headers||{})}});
    const data = await response.json().catch(()=>({error:'The server returned an unreadable response.'}));
    if(!response.ok) throw new Error(data.error || 'The request could not be completed.');
    return data;
  }
  async function refreshCsrf(){ const d=await request('/api/auth/csrf.php'); state.csrf=d.csrf_token; }
  async function post(url,payload){ return request(url,{method:'POST',headers:{'X-CSRF-Token':state.csrf},body:JSON.stringify(payload)}); }
  function showDashboard(user){
    state.user=user; $('auth-view').classList.add('hidden'); $('dashboard-view').classList.remove('hidden'); $('logout-button').classList.remove('hidden');
    $('user-name').textContent=user.display_name.split(' ')[0]; $('today-label').textContent=new Intl.DateTimeFormat('en-ZA',{weekday:'short',day:'numeric',month:'short',year:'numeric'}).format(new Date()).toUpperCase();
    loadDashboard();
  }
  function showAuth(){ $('dashboard-view').classList.add('hidden');$('auth-view').classList.remove('hidden');$('logout-button').classList.add('hidden'); }
  function showLoginForm(){ $('login-form').classList.remove('hidden');$('register-form').classList.add('hidden'); }
  function showRegisterForm(){ $('login-form').classList.add('hidden');$('register-form').classList.remove('hidden');$('register-message').textContent=''; }
  async function loadDashboard(){
    try{
      const month=today().slice(0,7);
      const [a,c,t,b,r]=await Promise.all([request('/api/accounts.php'),request('/api/categories.php'),request('/api/transactions.php?limit=100'),request('/api/budgets.php?month='+encodeURIComponent(month)),request('/api/recurring-bills.php')]);
      state.accounts=a.accounts||[];state.categories=c.categories||[];state.transactions=t.transactions||[];state.budgets=b.budgets||[];state.recurringBills=r.recurring_bills||[];
      render();
    }catch(e){ $('accounts-list').innerHTML='<p class="empty-state">'+esc(e.message)+'</p>'; }
  }
  function render(){
    const balance=state.accounts.reduce((sum,a)=>sum+(['credit_card','loan'].includes(a.account_type)?-1:1)*Number(a.balance_minor||0),0);
    const month=today().slice(0,7);
    const monthly=state.transactions.filter(t=>String(t.transaction_date).startsWith(month));
    const income=monthly.filter(t=>t.transaction_type==='income').reduce((s,t)=>s+Number(t.amount_minor),0);
    const spend=monthly.filter(t=>t.transaction_type==='expense').reduce((s,t)=>s+Number(t.amount_minor),0);
    $('total-balance').textContent=money(balance);$('month-income').textContent=money(income);$('month-spending').textContent=money(spend);$('month-net').textContent=money(income-spend);
    $('month-net').classList.toggle('negative',income<spend);$('month-net').classList.toggle('positive',income>=spend);
    $('account-count').textContent=state.accounts.length+' ACCOUNT'+(state.accounts.length===1?'':'S');
    const icons={current:'▤',savings:'◈',cash:'R',credit_card:'▣',investment:'↗',loan:'⌁',other:'◉'};
    $('accounts-list').innerHTML=state.accounts.length?state.accounts.map(a=>'<div class="account-row"><span class="account-icon">'+(icons[a.account_type]||'◉')+'</span><div class="row-main"><strong>'+esc(a.name)+'</strong><small>'+esc(a.account_type.replace('_',' '))+'</small></div><span class="row-value '+(Number(a.balance_minor)<0?'negative':'')+'">'+money(a.balance_minor)+'</span></div>').join(''):'<p class="empty-state">No accounts yet. Add your first bank, savings or cash account.</p>';
    $('transactions-list').innerHTML=state.transactions.length?state.transactions.slice(0,10).map(t=>'<div class="transaction-row"><span class="account-icon">'+(t.transaction_type==='income'?'↙':'↗')+'</span><div class="row-main"><strong>'+esc(t.description)+'</strong><small>'+esc(t.category_name||'Uncategorised')+' · '+esc(t.transaction_date)+'</small></div><span class="row-value '+(t.transaction_type==='income'?'positive':'')+'">'+(t.transaction_type==='income'?'+':'−')+money(t.amount_minor)+'</span></div>').join(''):'<p class="empty-state">Your transactions will appear here when you record income or spending.</p>';
    $('transaction-account').innerHTML=state.accounts.filter(a=>Number(a.is_active)===1).map(a=>'<option value="'+a.id+'">'+esc(a.name)+'</option>').join('');
    updateCategoryOptions();
    updateBudgetCategoryOptions();
    renderBudgets();
    renderRecurringBills();
    updateRecurringOptions();
  }
  function renderBudgets(){
    const host=$('budgets-list');
    if(!state.budgets.length){host.innerHTML='<p class="empty-state">No budgets set for this month yet. Add a category budget to see how your spending is tracking.</p>';return;}
    host.innerHTML=state.budgets.map(b=>{
      const limit=Number(b.amount_minor)||0, spent=Number(b.spent_minor)||0;
      const pct=limit?Math.round(spent/limit*100):0, width=Math.min(100,Math.max(0,pct));
      const remaining=limit-spent, over=remaining<0;
      return '<div class="budget-row"><div class="budget-top"><div><strong>'+esc(b.category_name)+'</strong><small>'+money(spent)+' of '+money(limit)+'</small></div><span class="budget-percent '+(over?'negative':'')+'">'+pct+'%</span></div><div class="budget-track"><span style="width:'+width+'%" class="'+(over?'over':'')+'"></span></div><small class="budget-remaining '+(over?'negative':'')+'">'+(over?'Over budget by '+money(Math.abs(remaining)):money(remaining)+' remaining')+'</small></div>';
    }).join('');
  }
  function renderRecurringBills(){
    const host=$('recurring-bills-list');
    if(!state.recurringBills.length){host.innerHTML='<p class="empty-state">No recurring bills added yet. Add rent, insurance, subscriptions or other regular commitments.</p>';return;}
    const todayDate=today();
    host.innerHTML=state.recurringBills.map(b=>{
      const due=String(b.next_due_date), inactive=Number(b.is_active)!==1, overdue=!inactive?due<todayDate:false;
      const dueLabel=due===todayDate?'Due today':overdue?'Overdue · '+due:'Next due · '+due;
      return '<div class="commitment-row"><div class="commitment-main"><div class="commitment-title"><strong>'+esc(b.name)+'</strong><span class="commitment-status '+(inactive?'inactive':overdue?'overdue':'')+'">'+(inactive?'PAUSED':overdue?'OVERDUE':'UPCOMING')+'</span></div><small>'+esc(b.category_name)+' · '+esc(b.frequency)+' · '+esc(b.account_name)+'</small><small class="commitment-due">'+dueLabel+'</small></div><div class="commitment-side"><strong>'+money(b.amount_minor)+'</strong>'+(inactive?'<button class="text-button" type="button" data-toggle="'+Number(b.id)+'" data-active="1">Resume</button>':'<button class="text-button mark-paid" type="button" data-paid="'+Number(b.id)+'">Record paid</button><button class="text-button" type="button" data-toggle="'+Number(b.id)+'" data-active="0">Pause</button>')+'</div></div>';
    }).join('');
    host.querySelectorAll('[data-toggle]').forEach(button=>button.addEventListener('click',async()=>{
      button.disabled=true;
      try{await post('/api/recurring-bills.php',{action:'set_active',id:Number(button.dataset.toggle),is_active:button.dataset.active==='1'});await loadDashboard();}
      catch(err){button.disabled=false;window.alert(err.message);try{await refreshCsrf();}catch(_){}}
    }));
    host.querySelectorAll('[data-paid]').forEach(button=>button.addEventListener('click',async()=>{
      if(!window.confirm('Record '+button.closest('.commitment-row').querySelector('.commitment-title strong').textContent+' as paid? This will add an expense transaction.'))return;
      button.disabled=true;button.textContent='Saving…';
      try{await post('/api/recurring-bills.php',{action:'mark_paid',id:Number(button.dataset.paid)});await loadDashboard();}
      catch(err){button.disabled=false;button.textContent='Record paid';window.alert(err.message);try{await refreshCsrf();}catch(_){}}
    }));
  }
  function updateRecurringOptions(){
    $('recurring-account').innerHTML=state.accounts.filter(a=>Number(a.is_active)===1).map(a=>'<option value="'+a.id+'">'+esc(a.name)+'</option>').join('');
    const list=state.categories.filter(c=>c.category_type==='expense');
    $('recurring-category').innerHTML=list.map(c=>'<option value="'+c.id+'">'+esc(c.name)+'</option>').join('');
    $('recurring-account').disabled=!state.accounts.some(a=>Number(a.is_active)===1);
    $('recurring-category').disabled=!list.length;
  }
  function updateBudgetCategoryOptions(){
    const list=state.categories.filter(c=>c.category_type==='expense');
    $('budget-category').innerHTML=list.map(c=>'<option value="'+c.id+'">'+esc(c.name)+'</option>').join('');
    $('budget-category').disabled=!list.length;
  }
  function updateCategoryOptions(){
    const type=$('transaction-type').value;
    const list=state.categories.filter(c=>c.category_type===type);
    $('transaction-category').innerHTML=list.map(c=>'<option value="'+c.id+'">'+esc(c.name)+'</option>').join('');
    $('transaction-category').disabled=!list.length;
  }
  $('login-form').addEventListener('submit',async e=>{
    e.preventDefault();const f=new FormData(e.currentTarget);$('auth-message').textContent='Signing in…';
    try{const d=await post('/api/auth/login.php',{email:f.get('email'),password:f.get('password')});await refreshCsrf();showDashboard(d.user);}
    catch(err){$('auth-message').textContent=err.message;try{await refreshCsrf();}catch(_){}}
  });
  $('show-signup').addEventListener('click',showRegisterForm);
  $('show-login').addEventListener('click',showLoginForm);
  $('register-form').addEventListener('submit',async e=>{
    e.preventDefault();const f=new FormData(e.currentTarget);$('register-message').textContent='Creating your account…';
    try{const d=await post('/api/auth/register.php',{display_name:f.get('display_name'),email:f.get('email'),password:f.get('password')});await refreshCsrf();e.currentTarget.reset();showDashboard(d.user);}
    catch(err){$('register-message').textContent=err.message;try{await refreshCsrf();}catch(_){}}
  });
  $('logout-button').addEventListener('click',async()=>{try{await post('/api/auth/logout.php',{});}catch(_){}state.user=null;showAuth();await refreshCsrf();});
  $('add-account-open').addEventListener('click',()=>{$('account-message').textContent='';$('account-dialog').showModal();});
  $('add-transaction-open').addEventListener('click',()=>{$('transaction-message').textContent='';$('transaction-date').value=today();render();$('transaction-dialog').showModal();});
  $('add-budget-open').addEventListener('click',()=>{$('budget-message').textContent='';$('budget-month').value=today().slice(0,7);updateBudgetCategoryOptions();$('budget-dialog').showModal();});
  $('add-recurring-open').addEventListener('click',()=>{$('recurring-message').textContent='';$('recurring-due').value=today();updateRecurringOptions();$('recurring-dialog').showModal();});
  document.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',()=>$(b.dataset.close).close()));
  $('transaction-type').addEventListener('change',updateCategoryOptions);
  $('account-form').addEventListener('submit',async e=>{
    e.preventDefault();const f=new FormData(e.currentTarget);$('account-message').textContent='Saving…';
    try{await post('/api/accounts.php',{name:f.get('name'),account_type:f.get('account_type'),opening_balance:f.get('opening_balance')||'0'});$('account-dialog').close();e.currentTarget.reset();await loadDashboard();}
    catch(err){$('account-message').textContent=err.message;try{await refreshCsrf();}catch(_){}}
  });
  $('transaction-form').addEventListener('submit',async e=>{
    e.preventDefault();const f=new FormData(e.currentTarget);$('transaction-message').textContent='Saving…';
    try{await post('/api/transactions.php',{transaction_type:f.get('transaction_type'),description:f.get('description'),amount:f.get('amount'),transaction_date:f.get('transaction_date'),account_id:Number(f.get('account_id')),category_id:Number(f.get('category_id')),notes:f.get('notes')});$('transaction-dialog').close();e.currentTarget.reset();await loadDashboard();}
    catch(err){$('transaction-message').textContent=err.message;try{await refreshCsrf();}catch(_){}}
  });
  $('recurring-form').addEventListener('submit',async e=>{
    e.preventDefault();const f=new FormData(e.currentTarget);$('recurring-message').textContent='Saving…';
    try{await post('/api/recurring-bills.php',{name:f.get('name'),account_id:Number(f.get('account_id')),category_id:Number(f.get('category_id')),amount:f.get('amount'),frequency:f.get('frequency'),next_due_date:f.get('next_due_date'),notes:f.get('notes')});$('recurring-dialog').close();e.currentTarget.reset();await loadDashboard();}
    catch(err){$('recurring-message').textContent=err.message;try{await refreshCsrf();}catch(_){}}
  });
  $('budget-form').addEventListener('submit',async e=>{
    e.preventDefault();const f=new FormData(e.currentTarget);$('budget-message').textContent='Saving…';
    try{await post('/api/budgets.php',{category_id:Number(f.get('category_id')),budget_month:f.get('budget_month'),amount:f.get('amount')});$('budget-dialog').close();e.currentTarget.reset();await loadDashboard();}
    catch(err){$('budget-message').textContent=err.message;try{await refreshCsrf();}catch(_){}}
  });
  (async()=>{try{await refreshCsrf();const [d,registration]=await Promise.all([request('/api/auth/me.php'),request('/api/auth/registration-status.php')]);if(d.authenticated)showDashboard(d.user);else{showAuth();$('signup-prompt').classList.toggle('hidden',!registration.enabled);}}catch(e){showAuth();$('auth-message').textContent=e.message;}})();
  if('serviceWorker' in navigator && location.protocol.startsWith('http'))window.addEventListener('load',()=>navigator.serviceWorker.register('/service-worker.js').catch(()=>{}));
})();