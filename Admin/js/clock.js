// 日付と時刻を更新する関数
function updateClock() {

  //現在の日付と時刻をまとめて取得する
  const now = new Date();

  // 現在の日付を取得
  const date = now.toLocaleDateString('ja-JP', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    weekday: 'short'
  });

  // 現在の時刻を取得
  const time = now.toLocaleTimeString('ja-JP', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false
  });

  // HTMLに表示
  document.getElementById('today-date').textContent = date;
  document.getElementById('current-time').textContent = time;
}

// 初回表示
updateClock();

// 1秒ごとに更新
setInterval(updateClock, 1000);