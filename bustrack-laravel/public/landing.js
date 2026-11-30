const dict = {
  en: {
    nav_home: "Home", nav_how: "How it works", nav_roles: "Roles", nav_features: "Features", nav_contact: "Contact", nav_login: "Log in",
    hero_badge: "Live university bus tracking",
    hero_title: "Know where your bus is,<br><em>before you get there.</em>",
    hero_sub: "Watch the bus move live on the map, see how long until it arrives, and tell the driver you're waiting with a single tap.",
    hero_cta1: "Start as a student", hero_cta2: "Driver & admin login",
    trust1: "Dedicated interfaces", trust2: "Real-time location", trust3: "Tap to alert",
    f1_t: "Bus arrives in 4 minutes", f1_s: "Tabarbour → University",
    f2_t: "Student waiting on your route", f2_s: "Alert shown on the driver's map",
    f3_t: "18 of 25 seats", f3_s: "Current bus capacity",
    scroll: "Scroll",
    how_eyebrow: "How it works", how_title: "Three steps, one bus.",
    s1_t: "Pick your bus", s1_p: "Choose the bus the admin created for your route and see its status and driver right away.",
    s2_t: "Track it live", s2_p: "Watch the bus move on the map and see the time left until it reaches you.",
    s3_t: "Tap “Waiting for bus”", s3_p: "The driver gets the alert as a marker on their map, so you never miss the bus.",
    st1: "Roles: student, driver, admin", st2: "Seats per bus (example)", st3: "Tap to alert the driver", st4: "Predefined routes",
    ph_hello: "Hi, where's your bus today?", ph_from: "Tabarbour", ph_to: "University",
    ph_b1: "Tabarbour bus", ph_d1: "Driver: Mohammad · arrives in 4 min", ph_live: "Live",
    ph_b2: "Jubeiha bus", ph_d2: "Driver: Khaled · 25/25", ph_full: "Full",
    ph_wait: "Waiting for bus",
    sc_eyebrow: "For students",
    sc_title: "No more waiting<br>for a full bus.",
    sc_p: "The driver registers every student who boards. When the bus reaches capacity, the student screen shows “Full” so nobody waits for nothing.",
    sc_l1: "Time to arrival updates in real time", sc_l2: "Bus status and driver name always in view", sc_l3: "Comments go straight to the admin",
    sc_cta: "Try the student screen",
    roles_eyebrow: "Three interfaces", roles_title: "Every user gets their own screen.",
    roles_sub: "Each role has its own login and profile, and an interface built for its tasks.",
    r1_t: "Student", r1_a: "Watches the bus move live", r1_b: "Sees the time left to arrival", r1_c: "Taps “Waiting for bus”", r1_d: "Writes a comment to the admin",
    r2_t: "Driver", r2_a: "Sees route, capacity and trip schedule", r2_b: "Gets waiting-student alerts on the map", r2_c: "Registers passengers until capacity is full", r2_d: "Sees the nearest driver and their phone",
    r3_t: "Admin", r3_a: "Follows live buses on the map", r3_b: "Creates routes and buses, assigns drivers", r3_c: "Sets the drivers' trip schedule", r3_d: "Reads student comments and writes his own",
    r_open: "Open interface →",
    ft_eyebrow: "Why BusTrack", ft_title: "Everything your ride needs, in one place.",
    ft1_t: "Live map", ft1_p: "Bus location updates in real time for students and admins.",
    ft2_t: "Arrival time", ft2_p: "Know how long until the bus reaches your stop.",
    ft3_t: "Waiting button", ft3_p: "One tap puts an alert marker on the driver's map.",
    ft4_t: "Capacity status", ft4_p: "When a bus is full, students see “Full”.",
    ft5_t: "Predefined routes", ft5_p: "Created by the admin and shown to the assigned driver.",
    ft6_t: "Comments to admin", ft6_p: "The student's voice reaches the dashboard directly.",
    cta_title: "Ready to go?", cta_p: "Open the app, pick your bus, and follow it until it reaches you.",
    cta_b1: "Get started", cta_b2: "Talk to us",
    ft_about: "A system that tracks university buses live and connects students, drivers and admins in one place.",
    fh1: "Project", fh2: "Sign in", fh3: "Contact",
    fl_student: "Student interface", fl_driver: "Driver interface", fl_admin: "Admin dashboard", fl_city: "Amman, Jordan", fl_note: "Graduation project"
  }
};

const ar = {};
document.querySelectorAll("[data-i18n]").forEach(el => {
  ar[el.dataset.i18n] = el.innerHTML;
});
dict.ar = ar;

const titles = { ar: "تتبّع الباص | BusTrack", en: "BusTrack | Live bus tracking" };
const langBtn = document.getElementById("langBtn");

function setLang(lang) {
  document.documentElement.lang = lang;
  document.documentElement.dir = lang === "ar" ? "rtl" : "ltr";
  document.title = titles[lang];
  document.querySelectorAll("[data-i18n]").forEach(el => {
    const value = dict[lang][el.dataset.i18n];
    if (value !== undefined) el.innerHTML = value;
  });
  langBtn.textContent = lang === "ar" ? "English" : "العربية";
  try { localStorage.setItem("lang", lang); } catch (e) {}
}

langBtn.addEventListener("click", () => {
  setLang(document.documentElement.lang === "ar" ? "en" : "ar");
});

let saved = null;
try { saved = localStorage.getItem("lang"); } catch (e) {}
if (saved === "en") setLang("en");

const nav = document.getElementById("nav");
const burger = document.getElementById("burger");
const navLinks = document.getElementById("navLinks");

function onScroll() {
  nav.classList.toggle("scrolled", window.scrollY > 20);
}
onScroll();
window.addEventListener("scroll", onScroll, { passive: true });

burger.addEventListener("click", () => {
  burger.classList.toggle("open");
  navLinks.classList.toggle("open");
});
navLinks.querySelectorAll("a").forEach(a => {
  a.addEventListener("click", () => {
    burger.classList.remove("open");
    navLinks.classList.remove("open");
  });
});

function animateCount(el) {
  const target = Number(el.dataset.to);
  const suffix = el.dataset.suffix || "";
  const duration = 1400;
  const start = performance.now();
  function frame(now) {
    const p = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - p, 3);
    el.textContent = Math.round(target * eased) + suffix;
    if (p < 1) requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);
}

const io = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (!entry.isIntersecting) return;
    entry.target.classList.add("in");
    entry.target.querySelectorAll(".count").forEach(animateCount);
    io.unobserve(entry.target);
  });
}, { threshold: 0.18 });

document.querySelectorAll(".reveal").forEach((el, i) => {
  el.style.transitionDelay = (i % 3) * 90 + "ms";
  io.observe(el);
});
