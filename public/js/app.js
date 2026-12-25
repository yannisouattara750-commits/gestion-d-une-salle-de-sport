'use strict';

const bouton = document.querySelector('.menu-bouton');
bouton?.addEventListener('click', () => {
    const ouvert = bouton.getAttribute('aria-expanded') !== 'true';
    bouton.setAttribute('aria-expanded', ouvert);
    document.getElementById('menu').classList.toggle('ouvert', ouvert);
});

document.addEventListener('submit', (e) => {
    const question = e.target.dataset.confirme;
    if (question && !confirm(question)) e.preventDefault();
});

document.querySelectorAll('[data-envoi]').forEach((s) => s.addEventListener('change', () => s.form.submit()));
document.querySelectorAll('[data-ouvre]').forEach((b) => b.addEventListener('click', () => document.getElementById(b.dataset.ouvre).showModal()));
document.querySelectorAll('[data-ferme]').forEach((b) => b.addEventListener('click', () => b.closest('dialog').close()));
document.querySelectorAll('[data-imprime]').forEach((b) => b.addEventListener('click', () => window.print()));
if (document.body.hasAttribute('data-impression')) window.addEventListener('load', () => window.print());

document.querySelector('[aria-invalid="true"]')?.focus();
