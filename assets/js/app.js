(function(){
  const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  const saved = localStorage.getItem('theme') || (prefersDark ? 'dark' : 'light');
  document.documentElement.classList.toggle('dark', saved==='dark');
  const btn = document.getElementById('themeBtn');
  if(btn){
    btn.addEventListener('click', ()=>{
      const dark = !document.documentElement.classList.contains('dark');
      document.documentElement.classList.toggle('dark', dark);
      localStorage.setItem('theme', dark ? 'dark' : 'light');
    });
  }
})();

function formatIQD(value){
  try{
    return new Intl.NumberFormat('ar-IQ',{ style:'currency', currency:'IQD', maximumFractionDigits:0 }).format(value);
  }catch(e){
    return (Math.round(value).toLocaleString('ar-IQ')) + ' ع.د';
  }
}
