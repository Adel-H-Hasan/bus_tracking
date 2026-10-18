[README (1).md](https://github.com/user-attachments/files/33629718/README.1.md)
# BusTrack

Real-time bus tracking web app with student, driver and admin pages.

Built by Adel Hasan, Fullstack Development, Orange.

## Quick links for the instructor

| What | Link |
|---|---|
| Live app | [Open the app](https://adel-h-hasan.github.io/bus_tracking/bus-tracker/) |
| Source code | [View on GitHub](https://github.com/Adel-H-Hasan/bus_tracking/tree/main/bus-tracker) |
| Firebase project | [Open Firebase console](https://console.firebase.google.com/project/bus-tracking-ebf92) |

## Demo accounts

Open the live app and sign in with any of these. Each role lands on its own page.

| Role | Email | Password | Opens |
|---|---|---|---|
| Admin | adelhasan560@gmail.com | adel44332211 | admin.html |
| Driver | adelhasan900@gmail.com | adel44332211 | driver.html |
| Student | adelhasan500@gmail.com | adel44332211 | student.html |

## What it does

- Student: picks a bus, sees its live position and ETA, presses "I'm waiting". Sees "bus full" when capacity is reached.
- Driver: presses Start trip and shares GPS. Sees waiting-student alert markers with a beep, and adds boarding students.
- Admin: creates routes (click the map for stops), creates buses, assigns a route and a driver to each bus.

## Tech stack

- Frontend: HTML, CSS, JavaScript
- Map: Leaflet + OpenStreetMap (no API key)
- Backend: Firebase Authentication (Email/Password) + Realtime Database
- Hosting: Firebase Hosting

## Project structure

    index.html          login and register
    student.html        student page
    driver.html         driver page
    admin.html          admin page
    database.rules.json Realtime Database security rules
    js/firebase-config.js
    js/common.js        shared helpers, ETA calculation

## Run it locally

Firebase Auth needs http(s), not file://. From the project folder:

    python3 -m http.server 8000

Open <http://localhost:8000>

GPS needs https on real phones, so use the live URL above when testing on a phone.

## Set up your own Firebase project

1. Go to [Firebase console](https://console.firebase.google.com) and create a project.
2. Build > Authentication > Get started > enable Email/Password.
3. Build > Realtime Database > Create database (locked mode).
4. Realtime Database > Rules tab > paste the content of database.rules.json > Publish.
5. Project settings > General > Your apps > add a Web app and copy the config object.
6. Paste the values into js/firebase-config.js. Make sure databaseURL matches the URL shown at the top of the Realtime Database page.
7. Deploy: firebase deploy

## Create the admin account

1. Open index.html > Create account (register with the email you want for admin).
2. Firebase console > Realtime Database > Data > users/(your uid) > change role to admin.
3. Sign out and sign in again. You are redirected to admin.html.

## First-use flow

1. Admin > Routes: add a route, click the map for each stop, name them, save.
2. Admin > Buses: add buses, assign a route and a driver (drivers register themselves first).
3. Driver: open driver.html, press Start trip, allow location. The bus appears live on every map.
4. Student: open student.html, pick the bus, see the ETA, press I'm waiting. The driver sees the alert marker and hears a beep.
5. Driver adds each boarding student. At capacity the student page shows "bus full".

## Data layout

    users/{uid}        name, phone, email, role
    buses/{busId}      name, capacity, routeId, driverId, driverName, driverPhone,
                       status, lat, lng, updatedAt, passengers/{id}
    routes/{routeId}   name, stops[{name, lat, lng}]
    schedules/{id}     busId, routeId, driverId, time, label
    waiting/{uid}      name, busId, routeId, lat, lng, at
    comments/{id}      uid, name, text, at

## Notes

- ETA is a straight-line estimate at 28 km/h with a 1.3 road factor. Change etaMinutes in js/common.js to tune it.
