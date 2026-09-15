

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Persist the checkbox first; only confirm the UI after the server succeeds.
document.querySelectorAll('.activity-completion').forEach((checkbox) => {
 checkbox.addEventListener('change', async () => {
  const wanted = checkbox.checked;
  const feedback = document.getElementById('activity-feedback');
  checkbox.disabled = true;
  try {
   const response = await fetch(checkbox.dataset.url, {
    method: 'PATCH',
    headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
    body: JSON.stringify({is_completed:wanted})
   });
   if (!response.ok) { throw new Error('Could not save. Please reload and try again.'); }
   const data = await response.json();
   checkbox.checked = data.is_completed;
   checkbox.closest('label').parentElement.querySelector('.completion-status').textContent = data.is_completed ? 'Completed' : 'Planned';
   const editCheckbox = checkbox.closest('.border').querySelector('input[name="is_completed"][type="checkbox"]');
   if (editCheckbox) { editCheckbox.checked = data.is_completed; }
   feedback.textContent = 'Activity saved.';
  } catch (error) { checkbox.checked = !wanted; feedback.textContent = error.message; }
  finally { checkbox.disabled = false; }
 });
});

// Load weather separately so a slow weather provider cannot block trip planning.
const weatherPanel = document.getElementById('trip-weather');
if (weatherPanel) {
    fetch(weatherPanel.dataset.url, {headers: {'Accept': 'text/html'}})
        .then((response) => {
            if (!response.ok || response.redirected) { throw new Error('Weather request failed'); }
            return response.text();
        })
        .then((html) => { weatherPanel.innerHTML = html; })
        .catch(() => { weatherPanel.textContent = 'Weather is temporarily unavailable. Please reload to try again. You can continue planning your trip.'; });
}
