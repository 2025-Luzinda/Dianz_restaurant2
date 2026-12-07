</main>
<style>
  .foot {
  background: linear-gradient(135deg, #1c1c1c, #2a1f1a);
  color: #f5f0e6;
  padding: 28px 20px;
  font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
  border-top: 3px solid #c9a227;
  box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.25);
}

.kh-footer__inner {
  max-width: 1100px;
  margin: 0 auto;
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

.kh-brand {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.kh-name {
  font-size: 1.35rem;
  font-weight: 700;
  letter-spacing: 1.5px;
  color: #f0e6c8;
  text-transform: uppercase;
}

.kh-motto {
  font-size: 0.95rem;
  color: #d4c9a8;
  font-style: italic;
}

.kh-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  font-size: 0.92rem;
  color: #e8dfc8;
}

.kh-sep {
  color: #c9a227;
  font-weight: 300;
}

.kh-support {
  color: #f0d78c;
  font-weight: 600;
}

/* Responsive */
@media (max-width: 640px) {
  .kh-footer__inner {
    flex-direction: column;
    text-align: center;
  }
  
  .kh-brand {
    align-items: center;
  }
  
  .kh-meta {
    justify-content: center;
  }
}
</style>
  
<footer class="foot"> <b>THANKS FOR DINING WITH US</b>
 
    <div class="kh-footer__inner">

      <div class="kh-brand">
        
        <span class="kh-name">DIANZ RESTAURANT</span>
        <span class="kh-motto">• <i>Enjoy every meal with us at a good price and stay healthy</i></span>
      </div>

      <div class="kh-meta">
        <span>&copy;DIANZ RESTAURANT</span>
        <span class="kh-sep">|</span>
        <span>Support: <strong class="kh-support">Adrian Luzinda</strong> (+256 704602060)</span>
      </div>




</footer>
</body>
</html>
