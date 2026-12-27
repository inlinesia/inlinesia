import { createRoot } from 'react-dom/client';
import HomePage from './pages/HomePage.jsx';

const rootElement = document.getElementById('react-home');

if (!(rootElement instanceof HTMLElement) || !window.inlinesiaReactHomeProps) {
    throw new Error('Data beranda React tidak tersedia untuk dirender.');
}

createRoot(rootElement).render(<HomePage {...window.inlinesiaReactHomeProps} />);
