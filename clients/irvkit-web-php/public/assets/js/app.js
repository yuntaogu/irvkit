// app.js —— single entry
import { initNav } from './nav.js';
export const NK = { version: '0.1.0' };

document.addEventListener('DOMContentLoaded', () => {
  initNav();
});