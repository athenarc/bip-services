document.addEventListener('DOMContentLoaded', () => {
    const brand = document.querySelector('.navbar-brand');
    const img = document.querySelector('.navbar-brand img');
    
    if (brand && img) {
        brand.addEventListener('mousemove', (e) => {
            const rect = brand.getBoundingClientRect();
            // Calculate mouse position relative to the center of the element
            const x = e.clientX - rect.left - rect.width / 2;
            const y = e.clientY - rect.top - rect.height / 2;
            
            // Normalize values (-1 to 1)
            const normX = x / (rect.width / 2);
            const normY = y / (rect.height / 2);
            
            // Calculate distance from center (0 at center, higher at edges)
            const dist = Math.sqrt(normX * normX + normY * normY);
            
            // Soft squeeze effect: pointer presses into the material
            // It scales down to 0.9 (squished) at the center, and less so towards the edges
            const scale = Math.min(1.0, 0.9 + (dist * 0.1));
            
            // Tilt away from the mouse as if it's yielding to the pressure
            const rotateX = normY * -20; 
            const rotateY = normX * 20;
            
            // Yield slightly (push away from the pointer)
            const translateX = normX * -3;
            const translateY = normY * -3;
            
            // Apply soft squeezy transform
            img.style.transform = `perspective(500px) translate(${translateX}px, ${translateY}px) scale(${scale}) rotateX(${rotateX}deg) rotateY(${rotateY}deg)`;
        });
        
        brand.addEventListener('mouseleave', () => {
            // Reset transforms
            img.style.transform = `perspective(500px) translate(0px, 0px) scale(1) rotateX(0deg) rotateY(0deg)`;
        });
    }
});
