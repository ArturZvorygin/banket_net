window.addEventListener('load', function() {
    const sliderContainer = document.querySelector('.slider-container');
    const slides = document.querySelectorAll('.slide');
    const prevBtn = document.querySelector('.slider-prev');
    const nextBtn = document.querySelector('.slider-next');
    
    if (!sliderContainer || !slides.length) return;
    
    let currentSlide = 0;
    const slideCount = slides.length;
    let autoSlide;
    
    function goToSlide(index) {
        if (index < 0) {
            currentSlide = slideCount - 1;
        } else if (index >= slideCount) {
            currentSlide = 0;
        } else {
            currentSlide = index;
        }
        sliderContainer.style.transform = `translateX(-${currentSlide * 300}px)`;
    }
    
    function nextSlide() {
        goToSlide(currentSlide + 1);
    }
    
    function prevSlide() {
        goToSlide(currentSlide - 1);
    }
    
    function startAutoSlide() {
        stopAutoSlide();
        autoSlide = setInterval(nextSlide, 3000);
    }
    
    function stopAutoSlide() {
        if (autoSlide) clearInterval(autoSlide);
    }
    
    if (prevBtn) {
        prevBtn.addEventListener('click', function() {
            prevSlide();
            stopAutoSlide();
            startAutoSlide();
        });
    }
    
    if (nextBtn) {
        nextBtn.addEventListener('click', function() {
            nextSlide();
            stopAutoSlide();
            startAutoSlide();
        });
    }
    
    startAutoSlide();
    goToSlide(0);
});