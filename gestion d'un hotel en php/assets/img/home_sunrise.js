// ===== HERO SLIDER (auto 3s + dots) =====
const slides = Array.from(document.querySelectorAll(".slide"));
const dots = Array.from(document.querySelectorAll(".dot-btn"));
let idx = 0;
let timer = null;

function goTo(i){
  idx = i;
  slides.forEach((s,k)=> s.classList.toggle("active", k===idx));
  dots.forEach((d,k)=> d.classList.toggle("active", k===idx));
}
function next(){
  goTo((idx+1) % slides.length);
}
function start(){
  stop();
  timer = setInterval(next, 3000);
}
function stop(){
  if(timer) clearInterval(timer);
}
dots.forEach(d=>{
  d.addEventListener("click", ()=>{
    goTo(Number(d.dataset.i));
    start();
  });
});
start();

// ===== Nav active on click (yellow + marks + move) =====
const navLinks = Array.from(document.querySelectorAll(".nav-link"));

navLinks.forEach(a=>{
  a.addEventListener("click", (e)=>{
    // Si c'est un lien vers une section (#), on garde la page et on active
    if(a.getAttribute("href")?.startsWith("#")){
      navLinks.forEach(x=>x.classList.remove("active"));
      a.classList.add("active");

      // petite animation "press"
      a.animate(
        [{ transform: "translateY(-2px)" }, { transform: "translateY(2px)" }],
        { duration: 180, easing: "ease-out" }
      );
    }
    // Si c'est LOGIN (autre page), on laisse la redirection normale
  });
});


// ===== Burger mobile =====
const burger = document.getElementById("navBurger");
const nav = document.getElementById("navLinks");
if(burger){
  burger.addEventListener("click", ()=>{
    const open = nav.style.display === "flex";
    nav.style.display = open ? "none" : "flex";
    nav.style.flexDirection = "column";
    nav.style.background = "rgba(11,42,85,.98)";
    nav.style.position = "absolute";
    nav.style.right = "4vw";
    nav.style.top = "70px";
    nav.style.padding = "14px";
    nav.style.border = "1px solid rgba(255,255,255,.25)";
  });
}

// ===== Offer squares click -> active blue =====
const offerGrid = document.getElementById("offerGrid");
if(offerGrid){
  const cards = Array.from(offerGrid.querySelectorAll(".offer-card"));
  cards.forEach(c=>{
    c.addEventListener("click", ()=>{
      cards.forEach(x=>x.classList.remove("is-active"));
      c.classList.add("is-active");
    });
  });
}

// ===== Team click avatar -> show profile =====
const members = [
  {
    name:"Mishu Ali",
    role:"RECEPTIONIST",
    bio:"Accueil, assistance clients, check-in/check-out et suivi des réservations au quotidien.",
    img:"../assets/img/team-1.jpg"
  },
  {
    name:"Sarah N.",
    role:"FRONT DESK",
    bio:"Gestion des demandes clients, organisation du séjour, orientation et assistance 24/7.",
    img:"../assets/img/team-2.jpg"
  },
  {
    name:"David K.",
    role:"MANAGER",
    bio:"Coordination des services, qualité, sécurité, expérience premium La Guerra Palace.",
    img:"../assets/img/team-3.jpg"
  },
  {
    name:"Lina M.",
    role:"CONCIERGE",
    bio:"Expériences Palace, recommandations VIP, itinéraires touristiques et réservation d’activités.",
    img:"../assets/img/team-4.jpg"
  }
];

const avatars = Array.from(document.querySelectorAll(".avatar"));
const teamPhoto = document.getElementById("teamPhoto");
const teamName  = document.getElementById("teamName");
const teamRole  = document.getElementById("teamRole");
const teamBio   = document.getElementById("teamBio");

avatars.forEach(a=>{
  a.addEventListener("click", ()=>{
    avatars.forEach(x=>x.classList.remove("active"));
    // ✅ BONUS: clic sur la grande photo -> membre suivant
let currentMemberIndex = 0;

// (1) quand on clique un avatar, on met à jour l’index courant
avatars.forEach(a => {
  a.addEventListener("click", () => {
    currentMemberIndex = Number(a.dataset.member) || 0;
  });
});

// (2) clic sur la grande photo => next
if (teamPhoto) {
  teamPhoto.style.cursor = "pointer";

  teamPhoto.addEventListener("click", () => {
    if (!members.length) return;

    currentMemberIndex = (currentMemberIndex + 1) % members.length;

    // Simule un clic sur l’avatar correspondant
    const nextAvatar = avatars.find(x => Number(x.dataset.member) === currentMemberIndex);
    if (nextAvatar) nextAvatar.click();
  });
}

    a.classList.add("active");

    const m = members[Number(a.dataset.member)];
    teamPhoto.style.backgroundImage = `url('${m.img}')`;
    teamName.textContent = m.name;
    teamRole.textContent = m.role;
    teamBio.textContent = m.bio;

    // petite anim
    teamPhoto.animate([{opacity:.3, transform:"scale(.98)"},{opacity:1, transform:"scale(1)"}], {duration:250});
  });
});

// ===== Gallery lightbox + zoom anim =====
const galleryItems = Array.from(document.querySelectorAll(".gitem"));
const lightbox = document.getElementById("lightbox");
const lbImg = document.getElementById("lbImg");
const lbClose = document.getElementById("lbClose");

galleryItems.forEach(it=>{
  it.addEventListener("click", ()=>{
    const bg = getComputedStyle(it).backgroundImage;
    lbImg.style.backgroundImage = bg;
    lightbox.classList.add("show");
    lbImg.animate([{transform:"scale(.95)",opacity:.5},{transform:"scale(1)",opacity:1}],{duration:220});
  });
});

function closeLb(){
  lightbox.classList.remove("show");
}
lbClose?.addEventListener("click", closeLb);
lightbox?.addEventListener("click", (e)=>{
  if(e.target === lightbox) closeLb();
});
document.addEventListener("keydown", (e)=>{
  if(e.key === "Escape") closeLb();
});


/* ==========================================================
   ✅ AJOUT TOURISME (SANS TOUCHER AU RESTE)
   - Filtre expériences
   - Planifier séjour (mini assistant)
   - Points d’intérêt (mini interaction)
========================================================== */

// ===== Experiences filter =====
const expFilter = document.getElementById("expFilter");
const expCards = Array.from(document.querySelectorAll(".exp-card"));

function setExpFilter(key){
  expCards.forEach(card=>{
    const cat = (card.dataset.cat || "").toLowerCase();
    const show = (key === "all") || (cat === key);
    card.style.display = show ? "" : "none";
  });

  // active button
  const btns = Array.from(expFilter?.querySelectorAll(".chip") || []);
  btns.forEach(b=> b.classList.toggle("active", (b.dataset.filter || "all") === key));
}

if(expFilter && expCards.length){
  expFilter.addEventListener("click", (e)=>{
    const btn = e.target.closest(".chip");
    if(!btn) return;
    setExpFilter((btn.dataset.filter || "all").toLowerCase());
  });
  setExpFilter("all");
}

// ===== Stay planner =====
const stayForm = document.getElementById("stayPlannerForm");
const plannerResult = document.getElementById("plannerResult");

function fmtMoney(n){
  try { return new Intl.NumberFormat("fr-FR").format(n) + " FCFA"; }
  catch { return n + " FCFA"; }
}

function daysBetween(d1, d2){
  const a = new Date(d1);
  const b = new Date(d2);
  const diff = b.getTime() - a.getTime();
  return Math.max(1, Math.round(diff / (1000*60*60*24)));
}

if(stayForm && plannerResult){
  stayForm.addEventListener("submit", (e)=>{
    e.preventDefault();

    const form = new FormData(stayForm);
    const arrival = form.get("arrival");
    const depart  = form.get("depart");
    const people  = Number(form.get("people") || 1);

    const interests = Array.from(stayForm.querySelectorAll("input[name='interest[]']:checked"))
      .map(x=>x.value);

    if(!arrival || !depart){
      plannerResult.innerHTML = `<div class="planner-alert">Veuillez choisir <b>vos dates</b> pour générer une suggestion.</div>`;
      return;
    }

    const nights = daysBetween(arrival, depart);

    // Suggestions simples (front-only). Plus tard: tu brancheras sur la BD.
    const roomSuggest = (people >= 3) ? "Suite Familiale" : (people === 2 ? "Deluxe Room" : "Single Room");

    const picks = [];
    if(interests.includes("culture")) picks.push("City Tour & monuments");
    if(interests.includes("nature")) picks.push("Randonnée / Parc Naturel");
    if(interests.includes("gastro")) picks.push("Food Tour & dégustation");
    if(interests.includes("beach"))  picks.push("Plage & Sunset cruise");
    if(picks.length === 0) picks.push("Découverte VIP (mix activités)");

    // Budget indicatif
    const baseNight = (roomSuggest === "Suite Familiale") ? 320000 : (roomSuggest === "Deluxe Room" ? 220000 : 150000);
    const estimate = baseNight * nights;

    plannerResult.innerHTML = `
      <div class="planner-card">
        <div class="planner-title">Votre séjour recommandé ✅</div>
        <div class="planner-row">
          <div><b>Durée :</b> ${nights} nuit(s)</div>
          <div><b>Voyageurs :</b> ${people}</div>
        </div>

        <div class="planner-row">
          <div><b>Chambre conseillée :</b> ${roomSuggest}</div>
          <div><b>Budget estimé :</b> ${fmtMoney(estimate)} <span class="planner-note">(hors extras)</span></div>
        </div>

        <div class="planner-list">
          <b>Expériences suggérées :</b>
          <ul>
            ${picks.map(p=>`<li>${p}</li>`).join("")}
          </ul>
        </div>

        <div class="planner-actions">
          <a class="planner-btn" href="reservations_public.php">Réserver une chambre</a>
          <a class="planner-btn ghost" href="../tour/experiences.php">Voir toutes les expériences</a>
        </div>
      </div>
    `;

    plannerResult.scrollIntoView({behavior:"smooth", block:"start"});
  });
}

// ===== POI mini interaction =====
const poiList = Array.from(document.querySelectorAll(".poi-item"));
const poiFocus = document.getElementById("poiFocus");

if(poiList.length && poiFocus){
  poiList.forEach(it=>{
    it.addEventListener("click", ()=>{
      poiList.forEach(x=>x.classList.remove("active"));
      it.classList.add("active");

      const name = it.dataset.name || "Point d’intérêt";
      const info = it.dataset.info || "";
      const dist = it.dataset.dist || "";

      poiFocus.innerHTML = `
        <div class="poi-focus-title">${name}</div>
        <div class="poi-focus-sub">${info} ${dist ? "• " + dist : ""}</div>
        <div class="poi-focus-tip">Astuce : le concierge peut organiser un itinéraire personnalisé selon vos goûts.</div>
      `;
    });
  });

  // active le 1er par défaut
  poiList[0].click();
}
