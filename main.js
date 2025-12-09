// Обновление счетчика активных пользователей
function updateOnlineCounter() {
    const counter = Math.floor(Math.random() * 20) + 1;
    const element = document.getElementById('online-users');
    if (element) {
        element.textContent = counter;
    }
}

// Запустить обновление при загрузке страницы
updateOnlineCounter();

// Обновлять каждые 5 секунд
setInterval(updateOnlineCounter, 5000);

// Обновление счетчика на странице аналитики
function updateAnalyticsCounter() {
    const onlineUsers = Math.floor(Math.random() * 15) + 1;
    const analyticsCounter = document.getElementById('online-users-analytics');
    if (analyticsCounter) {
        analyticsCounter.textContent = onlineUsers;
    }
}

// Форма обратной связи
function handleSubmit(event) {
    event.preventDefault();
    alert('Спасибо! Ваше сообщение отправлено. Мы свяжемся с вами в ближайшее время.');
    event.target.reset();
}

// Защита от копирования текста
document.addEventListener('copy', function(e) {
    e.preventDefault();
    alert('Копирование защищено. Пожалуйста, обратитесь к автору для получения информации.');
});