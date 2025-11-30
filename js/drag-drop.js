'use strict';

const exerciseList = document.querySelector('#exercise-list');
const planDropzone = document.querySelector('#plan-dropzone');
const workoutForm = document.querySelector('#workout-form');
const workoutPayloadInput = document.querySelector('#workout-payload');
const exerciseSearchInput = document.querySelector('#exercise-search');
const exerciseCategorySelect = document.querySelector('#exercise-category');
const existingWorkoutSelect = document.querySelector('#existing-workout');
const copyExistingWorkoutBtn = document.querySelector('#copy-existing-workout');
const workoutDateInput = document.querySelector('#workout-date');

let dragItem = null;
let planItems = [];

if (exerciseList && planDropzone) {
    exerciseList.addEventListener('dragstart', (e) => {
        const target = e.target.closest('[data-exercise-id]');
        if (!target) return;
        dragItem = {
            id: target.dataset.exerciseId,
            name: target.dataset.exerciseName,
            category: target.dataset.exerciseCategory,
        };
        e.dataTransfer.effectAllowed = 'move';
    });

    exerciseList.addEventListener('dragend', () => {
        dragItem = null;
    });

    planDropzone.addEventListener('dragover', (e) => {
        if (!dragItem) return;
        e.preventDefault();
    });

    planDropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        if (!dragItem) return;
        if (planDropzone.firstElementChild && planDropzone.firstElementChild.dataset && planDropzone.firstElementChild.dataset.placeholder) {
            planDropzone.innerHTML = '';
        }
        addPlanItem(dragItem);
        dragItem = null;
    });
}

function renderPlan() {
    planDropzone.innerHTML = '';

    if (planItems.length === 0) {
        const placeholder = document.createElement('div');
        placeholder.dataset.placeholder = '1';
        placeholder.textContent = 'Przeciągnij ćwiczenia tutaj';
        placeholder.style.color = 'var(--text-secondary)';
        placeholder.style.textAlign = 'center';
        placeholder.style.width = '100%';
        planDropzone.appendChild(placeholder);
        return;
    }

    planItems.forEach((item, index) => {
        const card = document.createElement('div');
        card.className = 'feature-item';
        card.style.marginBottom = '0.7rem';
        card.draggable = true;
        card.dataset.index = String(index);

        card.innerHTML = `
            <div class="flex-between mb-1">
                <div class="feature-title">${item.name}</div>
                <button type="button" class="btn btn-ghost" data-action="remove" style="padding:0.1rem 0.6rem; font-size:0.75rem;">Usuń</button>
            </div>
            <div class="grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); gap:0.4rem; font-size:0.75rem;">
                <div>
                    <label>Serie</label>
                    <input type="number" min="1" max="10" value="${item.sets}" data-field="sets" class="form-input" style="padding:0.3rem 0.5rem; border-radius:8px;" />
                </div>
                <div>
                    <label>Powt.</label>
                    <input type="number" min="1" max="50" value="${item.reps}" data-field="reps" class="form-input" style="padding:0.3rem 0.5rem; border-radius:8px;" />
                </div>
                <div>
                    <label>Przerwa (s)</label>
                    <input type="number" min="10" max="600" value="${item.rest}" data-field="rest" class="form-input" style="padding:0.3rem 0.5rem; border-radius:8px;" />
                </div>
            </div>
        `;

        card.addEventListener('dragstart', (e) => {
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', String(index));
        });

        card.addEventListener('dragover', (e) => {
            e.preventDefault();
        });

        card.addEventListener('drop', (e) => {
            e.preventDefault();
            const fromIndex = Number(e.dataTransfer.getData('text/plain'));
            const toIndex = Number(card.dataset.index);
            if (Number.isNaN(fromIndex) || Number.isNaN(toIndex)) return;
            const [moved] = planItems.splice(fromIndex, 1);
            planItems.splice(toIndex, 0, moved);
            syncPayload();
            renderPlan();
        });

        card.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action="remove"]');
            if (btn) {
                const idx = Number(card.dataset.index);
                planItems.splice(idx, 1);
                syncPayload();
                renderPlan();
            }
        });

        card.querySelectorAll('input[data-field]').forEach((input) => {
            input.addEventListener('input', () => {
                const field = input.dataset.field;
                const value = Number(input.value) || 0;
                const idx = Number(card.dataset.index);
                if (!planItems[idx]) return;
                if (field === 'sets') planItems[idx].sets = value;
                if (field === 'reps') planItems[idx].reps = value;
                if (field === 'rest') planItems[idx].rest = value;
                syncPayload();
            });
        });

        planDropzone.appendChild(card);
    });
}

function addPlanItem(ex) {
    planItems.push({
        exerciseId: ex.id,
        name: ex.name,
        category: ex.category,
        sets: 3,
        reps: 10,
        rest: 60,
    });
    syncPayload();
    renderPlan();
}

function syncPayload() {
    if (!workoutPayloadInput) return;
    workoutPayloadInput.value = JSON.stringify(planItems);
}

function applyExerciseFilters() {
    if (!exerciseList) return;
    const query = (exerciseSearchInput?.value || '').toLowerCase();
    const category = exerciseCategorySelect?.value || '';
    exerciseList.querySelectorAll('[data-exercise-id]').forEach((el) => {
        const name = el.dataset.exerciseName.toLowerCase();
        const cat = el.dataset.exerciseCategory || '';
        const matchName = name.includes(query);
        const matchCat = !category || cat === category;
        el.style.display = matchName && matchCat ? '' : 'none';
    });
}

if (exerciseSearchInput && exerciseList) {
    exerciseSearchInput.addEventListener('input', applyExerciseFilters);
}

if (exerciseCategorySelect && exerciseList) {
    exerciseCategorySelect.addEventListener('change', applyExerciseFilters);
}

if (existingWorkoutSelect && copyExistingWorkoutBtn && workoutDateInput) {
    copyExistingWorkoutBtn.addEventListener('click', () => {
        const workoutId = existingWorkoutSelect.value;
        const targetDate = workoutDateInput.value;
        if (!workoutId || !targetDate) return;
        window.location.href = `copy_workout.php?source_id=${encodeURIComponent(workoutId)}&target_date=${encodeURIComponent(targetDate)}`;
    });
}

renderPlan();
