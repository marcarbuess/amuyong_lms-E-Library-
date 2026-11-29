<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Amuyong Elementary School E-Library: find, borrow, and manage books online.">
<title>Amuyong Elementary School E-Library</title>
<link rel="icon" href="images/logoo-removebg-preview.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root{
  --green-1:#1b361b;
  --green-2:#142a14;
  --green-3:#0b170b;
  --mint:#8fe3a8;
  --text:#ffffff;
  --muted:#b8cfb8;
  --line:rgba(255,255,255,.16);
  --glass:rgba(255,255,255,.08);
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth;scroll-snap-type:y proximity}
body{font-family:'Nunito Sans',Arial,sans-serif;color:var(--text);line-height:1.65;
  background:linear-gradient(180deg,var(--green-1),var(--green-2) 55%,var(--green-3));background-attachment:fixed;overflow-x:hidden}
h1,h2,h3{font-family:'Bricolage Grotesque',Arial,sans-serif;line-height:1.1;letter-spacing:-.02em}
a{color:inherit;text-decoration:none}
:focus-visible{outline:3px solid var(--mint);outline-offset:3px}
.wrap{max-width:1100px;margin:0 auto;padding:0 clamp(20px,5vw,40px);width:100%}

/* Floating pill navbar (stays on screen while scrolling) */
.nav{position:fixed;top:18px;left:50%;transform:translateX(-50%);z-index:50;
  width:calc(100% - 32px);max-width:1100px;display:flex;align-items:center;justify-content:space-between;gap:12px;
  padding:8px 8px 8px 18px;border-radius:999px;background:rgba(11,23,11,.6);
  border:1px solid var(--line);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}
.brand{display:flex;align-items:center;gap:10px;font-family:'Bricolage Grotesque',sans-serif;font-weight:600;font-size:1.05rem}
.brand img{height:36px;width:auto}
.links{display:flex;align-items:center;gap:6px}
.links a{padding:8px 16px;border-radius:999px;font-weight:600;font-size:.93rem;color:var(--muted)}
.links a:hover{color:var(--text);background:var(--glass)}

/* Every section = one full screen */
.screen{min-height:100vh;min-height:100svh;display:flex;flex-direction:column;justify-content:center;
  padding:104px 0 56px;scroll-snap-align:start;scroll-margin-top:0}
.screen.alt{background:rgba(0,0,0,.2)}
h2{font-size:clamp(1.9rem,4.2vw,2.9rem);font-weight:700}
.sub{color:var(--muted);margin-top:12px;max-width:54ch}
.ico{flex:none;width:48px;height:48px;border-radius:50%;background:var(--mint);color:var(--green-3);display:grid;place-items:center;font-size:1.1rem}

/* 1. Hero */
.hero{gap:clamp(28px,5vh,52px);text-align:center;
  background-color:var(--green-1);
  background-image:linear-gradient(180deg,rgba(11,23,11,.88) 0%,rgba(27,54,27,.58) 42%,rgba(11,23,11,.94) 100%),url('images/amuyong.jpg');
  background-size:cover;background-position:center;background-repeat:no-repeat}
.hero h1{font-size:clamp(2.2rem,5.6vw,4.1rem);font-weight:700;max-width:17ch;margin:0 auto 14px}
.hero p.lead{color:var(--muted);font-size:clamp(1rem,2vw,1.15rem);max-width:50ch;margin:0 auto}
.portals{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;text-align:left}
.portal{display:flex;align-items:center;gap:16px;padding:18px 20px;border-radius:20px;background:var(--glass);
  border:1px solid var(--line);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);transition:background .15s,border-color .15s}
.portal:hover{background:rgba(255,255,255,.15);border-color:var(--mint)}
.portal h3{font-size:1.1rem;font-weight:600;margin-bottom:2px}
.portal span{display:block;color:var(--muted);font-size:.86rem;line-height:1.4}
.portal .chev{margin-left:auto;color:var(--mint);flex:none}

/* 2. About the school */
.addr{display:flex;align-items:center;gap:10px;color:var(--muted);margin-top:12px}
.addr i{color:var(--mint)}
.vm{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-top:36px}
.card{padding:clamp(24px,3.5vw,36px);border-radius:24px;background:var(--glass);border:1px solid var(--line)}
.card .head{display:flex;align-items:center;gap:14px;margin-bottom:16px}
.card h3{font-size:1.6rem}
.card p{color:var(--muted);font-size:.98rem}
.card p + p{margin-top:12px}
.card ul{list-style:none;display:grid;gap:10px;color:var(--muted);font-size:.95rem}
.card li{display:flex;gap:10px}
.card li i{color:var(--mint);margin-top:6px;font-size:.6rem}

/* 3. Core values */
.center{text-align:center}
.center .sub{margin-left:auto;margin-right:auto}
.values{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-top:44px}
.value{padding:40px 20px;border-radius:24px;background:var(--glass);border:1px solid var(--line);text-align:center}
.value .ico{width:76px;height:76px;font-size:1.8rem;margin:0 auto 20px}
.value h3{font-size:1.3rem}

/* 4. About the E-Library */
.split{display:grid;grid-template-columns:1fr 1fr;gap:clamp(32px,6vw,72px);align-items:center}
.checks{list-style:none;display:grid;gap:14px}
.checks li{display:flex;gap:14px;align-items:flex-start;padding:18px 20px;border-radius:16px;background:var(--glass);border:1px solid var(--line)}
.checks i{color:var(--mint);margin-top:4px}
.checks b{display:block;font-family:'Bricolage Grotesque',sans-serif;font-size:1.1rem;font-weight:600}
.checks span{color:var(--muted);font-size:.95rem}

/* 5. How it works */
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:40px;counter-reset:s}
.step{padding:30px;border-radius:24px;background:var(--glass);border:1px solid var(--line)}
.step::before{counter-increment:s;content:counter(s);display:grid;place-items:center;width:38px;height:38px;border-radius:50%;
  background:var(--mint);color:var(--green-3);font-family:'Bricolage Grotesque',sans-serif;font-weight:700;margin-bottom:18px}
.step h3{font-size:1.3rem;margin-bottom:6px}
.step p{color:var(--muted);font-size:.96rem}

/* 6. Contact + footer (together fill one screen) */
.last{min-height:100vh;min-height:100svh;display:flex;flex-direction:column;scroll-snap-align:start}
.last .screen{flex:1;min-height:0}
.contact{border-radius:28px;padding:clamp(28px,5vw,52px);background:linear-gradient(135deg,rgba(143,227,168,.16),rgba(255,255,255,.04));border:1px solid var(--line)}
.cols{display:grid;grid-template-columns:repeat(3,1fr);gap:22px;margin-top:32px}
.col{display:flex;gap:14px;align-items:center;min-width:0}
.col small{display:block;color:var(--muted);font-size:.8rem}
.col b{font-size:1rem;overflow-wrap:anywhere}
.footer{border-top:1px solid var(--line);padding:24px 0;color:var(--muted);font-size:.88rem}
.footer .wrap{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}

@media (max-width:900px){
  .portals,.vm,.values,.split,.steps,.cols{grid-template-columns:1fr}
  .values{grid-template-columns:1fr 1fr}
  .brand span{display:none}
  .links a{padding:7px 10px;font-size:.82rem}
  .screen{padding-top:96px}
}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{transition:none!important}}
</style>
</head>
<body>

<nav class="nav">
  <a href="#home" class="brand">
    <img src="images/logoo-removebg-preview.png" alt="Amuyong Elementary School logo">
    <span>Amuyong E-Library</span>
  </a>
  <div class="links">
    <a href="#about">About</a>
    <a href="#values">Values</a>
    <a href="#how">How it works</a>
    <a href="#contact">Contact</a>
  </div>
</nav>

<!-- 1. Home -->
<header class="screen hero" id="home">
  <div class="wrap">
    <h1>Amuyong Elementary School E-Library</h1>
    <p class="lead">Find books, borrow them, and keep track of due dates, all in one place.</p>
  </div>
  <div class="wrap" id="portals">
    <div class="portals">
      <a href="teacher/login.php" class="portal">
        <div class="ico"><i class="fas fa-chalkboard-teacher" aria-hidden="true"></i></div>
        <div><h3>Teacher's Portal</h3><span>Search, reserve, and track your books.</span></div>
        <i class="fas fa-chevron-right chev" aria-hidden="true"></i>
      </a>
      <a href="librarian/login.php" class="portal">
        <div class="ico"><i class="fas fa-book-reader" aria-hidden="true"></i></div>
        <div><h3>Librarian Portal</h3><span>Manage borrowing, returns, and inventory.</span></div>
        <i class="fas fa-chevron-right chev" aria-hidden="true"></i>
      </a>
      <a href="admin/login.php" class="portal">
        <div class="ico"><i class="fas fa-user-shield" aria-hidden="true"></i></div>
        <div><h3>Admin Portal</h3><span>Manage accounts, reports, and settings.</span></div>
        <i class="fas fa-chevron-right chev" aria-hidden="true"></i>
      </a>
    </div>
  </div>
</header>

<main>
  <!-- 2. About the school: vision and mission -->
  <section class="screen" id="about">
    <div class="wrap">
      <h2>Amuyong Elementary School</h2>
      <p class="addr"><i class="fas fa-location-dot" aria-hidden="true"></i> Amuyong-Kaytitinga Rd, Amuyong, Alfonso, Cavite, Philippines</p>
      <div class="vm">
        <div class="card">
          <div class="head"><div class="ico"><i class="far fa-eye" aria-hidden="true"></i></div><h3>Vision</h3></div>
          <p>We dream of Filipinos who passionately love their country and whose values and competencies enable them to realize their full potential and contribute meaningfully to building the nation.</p>
          <p>As a learner-centered public institution, the Department of Education continuously improves itself to better serve its stakeholders.</p>
        </div>
        <div class="card">
          <div class="head"><div class="ico"><i class="fas fa-bullseye" aria-hidden="true"></i></div><h3>Mission</h3></div>
          <p>To protect and promote the right of every Filipino to quality, equitable, culture-based, and complete basic education where:</p>
          <ul style="margin-top:14px">
            <li><i class="fas fa-circle" aria-hidden="true"></i>Students learn in a child-friendly, gender-sensitive, safe, and motivating environment.</li>
            <li><i class="fas fa-circle" aria-hidden="true"></i>Teachers facilitate learning and constantly nurture every learner.</li>
            <li><i class="fas fa-circle" aria-hidden="true"></i>Administrators and staff, as stewards of the institution, ensure an enabling and supportive environment for effective learning to happen.</li>
            <li><i class="fas fa-circle" aria-hidden="true"></i>Family, community, and other stakeholders are actively engaged and share responsibility for developing life-long learners.</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. Core values -->
  <section class="screen alt" id="values">
    <div class="wrap center">
      <h2>Core Values</h2>
      <div class="values">
        <div class="value"><div class="ico"><i class="fas fa-pray" aria-hidden="true"></i></div><h3>Maka-Diyos</h3></div>
        <div class="value"><div class="ico"><i class="fas fa-users" aria-hidden="true"></i></div><h3>Maka-tao</h3></div>
        <div class="value"><div class="ico"><i class="fas fa-leaf" aria-hidden="true"></i></div><h3>Makakalikasan</h3></div>
        <div class="value"><div class="ico"><i class="fas fa-flag" aria-hidden="true"></i></div><h3>Makabansa</h3></div>
      </div>
    </div>
  </section>

  <!-- 4. About the E-Library -->
  <section class="screen" id="library">
    <div class="wrap split">
      <div>
        <h2>A simpler way to run our school library</h2>
        <p class="sub">The E-Library replaces the manual logbook, so borrowing records are accurate and easy to find.</p>
      </div>
      <ul class="checks">
        <li><i class="fas fa-circle-check" aria-hidden="true"></i><div><b>Search the catalog</b><span>Teachers can find books for their lessons.</span></div></li>
        <li><i class="fas fa-circle-check" aria-hidden="true"></i><div><b>Record every transaction</b><span>The librarian logs borrowed and returned books in seconds.</span></div></li>
        <li><i class="fas fa-circle-check" aria-hidden="true"></i><div><b>Follow up on overdue books</b><span>See what's late and print reports when needed.</span></div></li>
      </ul>
    </div>
  </section>

  <!-- 5. How it works -->
  <section class="screen alt" id="how">
    <div class="wrap">
      <h2>How borrowing works</h2>
      <div class="steps">
        <div class="step"><h3>Search</h3><p>Look up a title, author, or subject in the Library computer.</p></div>
        <div class="step"><h3>Borrow</h3><p>Borrow to your name and advisory teacher, then librarian records it.</p></div>
        <div class="step"><h3>Return</h3><p>Bring it back by the due date. The librarian records it.</p></div>
      </div>
    </div>
  </section>

  <!-- 6. Contact + footer -->
  <div class="last">
    <section class="screen" id="contact">
      <div class="wrap">
        <div class="contact">
          <h2>Need help?</h2>
          <p class="sub">Reach the school library using the details below.</p>
          <div class="cols">
            <div class="col"><div class="ico"><i class="far fa-user" aria-hidden="true"></i></div><div><small>Librarian</small><b>Nenita A. Sarabia</b></div></div>
            <div class="col"><div class="ico"><i class="far fa-envelope" aria-hidden="true"></i></div><div><small>Email</small><b>nenita.sarabia001@deped.gov.ph</b></div></div>
            <div class="col"><div class="ico"><i class="fas fa-phone" aria-hidden="true"></i></div><div><small>Phone</small><b>0912 104 5897</b></div></div>
          </div>
        </div>
      </div>
    </section>
    <footer class="footer">
      <div class="wrap">
        <span>&copy; 2026 Amuyong Elementary School</span>
        <span>E-Library System</span>
      </div>
    </footer>
  </div>
</main>

</body>
</html>