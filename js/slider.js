// js/slider.js - слайдер для личного кабинета (без точек)

// Ждем полной загрузки страницы
window.addEventListener('load', function() {
    console.log('Слайдер инициализация...');
    
    // Получаем элементы слайдера
    const sliderWrapper = document.querySelector('.slider-wrapper');
    const sliderContainer = document.querySelector('.slider-container');
    const slides = document.querySelectorAll('.slide');
    const prevButton = document.querySelector('.slider-prev');
    const nextButton = document.querySelector('.slider-next');
    
    // Проверяем, что все элементы найдены
    if (!sliderContainer || !slides.length) {
        console.log('Элементы слайдера не найдены');
        return;
    }
    
    console.log('Найдено слайдов:', slides.length);
    
    let currentSlide = 0;
    const slideCount = slides.length;
    let autoSlideInterval;
    
    // Функция для переключения на конкретный слайд
    function goToSlide(index) {
        console.log('Переход на слайд:', index);
        
        // Зацикливаем слайды
        if (index < 0) {
            currentSlide = slideCount - 1;
        } else if (index >= slideCount) {
            currentSlide = 0;
        } else {
            currentSlide = index;
        }
        
        // Сдвигаем контейнер
        sliderContainer.style.transform = `translateX(-${currentSlide * 100}%)`;
    }
    
    // Функция для следующего слайда
    function nextSlide() {
        console.log('Следующий слайд');
        goToSlide(currentSlide + 1);
    }
    
    // Функция для предыдущего слайда
    function prevSlide() {
        console.log('Предыдущий слайд');
        goToSlide(currentSlide - 1);
    }
    
    // Функция для запуска автослайда
    function startAutoSlide() {
        stopAutoSlide();
        console.log('Запуск автослайда');
        autoSlideInterval = setInterval(function() {
            console.log('Автослайд: переключение');
            nextSlide();
        }, 3000); // 3 секунды
    }
    
    // Функция для остановки автослайда
    function stopAutoSlide() {
        if (autoSlideInterval) {
            console.log('Остановка автослайда');
            clearInterval(autoSlideInterval);
        }
    }
    
    // Назначаем обработчики на кнопки
    if (prevButton) {
        prevButton.addEventListener('click', function() {
            prevSlide();
            stopAutoSlide();
            startAutoSlide();
        });
    }
    
    if (nextButton) {
        nextButton.addEventListener('click', function() {
            nextSlide();
            stopAutoSlide();
            startAutoSlide();
        });
    }
    
    // Останавливаем автослайд при наведении мыши
    if (sliderWrapper) {
        sliderWrapper.addEventListener('mouseenter', function() {
            console.log('Мышь наведена - пауза');
            stopAutoSlide();
        });
        
        sliderWrapper.addEventListener('mouseleave', function() {
            console.log('Мышь убрана - запуск');
            startAutoSlide();
        });
    }
    
    // Инициализируем первый слайд
    goToSlide(0);
    
    // Запускаем автослайд
    startAutoSlide();
    
    console.log('Слайдер инициализирован');
});