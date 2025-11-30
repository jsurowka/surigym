'use strict';

// Mobile nav toggle (rozszerzalne na przyszłość)
const navToggle = document.querySelector('.nav-toggle');
const navLinks = document.querySelector('.nav-links');

if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => {
        const isOpen = navLinks.style.display === 'flex';
        navLinks.style.display = isOpen ? 'none' : 'flex';
    });
}

// Prosta walidacja formularzy auth po stronie klienta (niedestrukcyjna)
const forms = document.querySelectorAll('form[novalidate]');
forms.forEach((form) => {
    form.addEventListener('submit', (e) => {
        if (!form.checkValidity()) {
            e.preventDefault();
        }
    });
});

// Obsługa kliknięcia dnia w kalendarzu – przejście do kreatora z ustawioną datą
const calendarButtons = document.querySelectorAll('[data-date]');
calendarButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
        const date = btn.dataset.date;
        if (!date) return;
        const copyFromId = btn.dataset.copyFrom;
        if (copyFromId) {
            window.location.href = `copy_workout.php?source_id=${encodeURIComponent(copyFromId)}&target_date=${encodeURIComponent(date)}`;
            return;
        }

        const workoutId = btn.dataset.workoutId;
        if (workoutId) {
            window.location.href = `edit_workout.php?id=${encodeURIComponent(workoutId)}`;
        } else {
            window.location.href = `workout-creator.php?date=${encodeURIComponent(date)}`;
        }
    });
});
