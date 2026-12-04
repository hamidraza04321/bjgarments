import bannerSlider from './store/banner-slider';
import productPicker from './store/product-picker';

// Livewire ships Alpine; register our components before it starts.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('productPicker', productPicker);
    window.Alpine.data('bannerSlider', bannerSlider);
});
