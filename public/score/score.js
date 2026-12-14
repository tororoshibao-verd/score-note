// 通常のPHPフォームと同じ応答を使い、開いたままの節・プレビューを保つ。
document.addEventListener('submit', async (event) => {
  const form = event.target;
  if (form.id !== 'prediction-form' || !window.fetch) return;
  event.preventDefault();

  const button = form.querySelector('button[type="submit"]');
  if (button.disabled) return;
  button.disabled = true;
  const status = form.querySelector('#send-status');
  status.textContent = '投稿しています…';

  try {
    const response = await fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { Accept: 'text/html' },
    });
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const main = document.getElementById('main');
    const nextMain = page.getElementById('main');
    if (!response.ok || !nextMain) throw new Error();

    if (form.elements.match_id.value === nextMain.querySelector('[name="match_id"]')?.value) {
      for (const section of main.querySelectorAll('details[open]')) {
        const nextSection = page.getElementById(section.id);
        if (nextSection) nextSection.open = true;
      }
    }
    main.replaceWith(nextMain);
    const focus = nextMain.querySelector('[aria-invalid="true"]')
      || nextMain.querySelector('[role="alert"], #answers [role="status"]')
      || nextMain.querySelector('#answers-title');
    if (focus) focus.focus();
    else nextMain.scrollIntoView();
  } catch {
    status.textContent = '送信結果を確認できませんでした。通信状況を確認し、もう一度お試しください。';
    button.disabled = false;
  }
});
