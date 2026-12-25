import Alpine from 'alpinejs';
import practice from './practice';
import profile from './profile';

window.Alpine = Alpine;

Alpine.data('practice', practice);
Alpine.data('profile', profile);

Alpine.start();
