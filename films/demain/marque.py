"""Le logo officiel : geometrie de la marque, chemin de la trainee, placement dans l'image."""
import numpy as np, re, pathlib
R = pathlib.Path(__file__).parent; SVG = next(q for q in (R.parent / 'un-tour-sur-notre-site/public/site/logo.svg', pathlib.Path('/home/user/nasirconsulting/films/un-tour-sur-notre-site/public/site/logo.svg')) if q.exists()).read_text()
# marque seule dans le ciel : echelle et position en pixels (repere de la marque : 1000 x 670)
ECH, OX, OY = .74, 540 - .74 * 500, 640 - .74 * 335
def axe(n=420):
    """ligne centrale du trait : montee, arche du n, puis le tour du C jusqu'a l'arc rouge"""
    a = []; L = lambda p, q, k: a.extend(np.linspace(p, q, k, endpoint=False)); c1, r1 = np.array([258.1, 258.3]), 185.5; c2, r2 = np.array([694., 357.]), 251.4
    L(np.array([72.6, 720.]), np.array([72.6, 258.3]), 60); t = np.linspace(np.pi, 2 * np.pi, 90, endpoint=False); a.extend(c1 + r1 * np.stack([np.cos(t), np.sin(t)], 1)); L(np.array([443.6, 258.3]), np.array([442.6, 357.]), 14); t = np.linspace(np.pi, np.pi - 2 * np.pi * .985 + .0, 260); a.extend(c2 + r2 * np.stack([np.cos(t), np.sin(t)], 1)); a = np.array(a); s = np.concatenate([[0], np.cumsum(np.linalg.norm(np.diff(a, axis=0), axis=1))]); q = np.linspace(0, s[-1] * .90, n); return np.stack([np.interp(q, s, a[:, k]) for k in (0, 1)], 1), q
def chemin_marque(n=420): a, q = axe(n); return a * ECH + [OX, OY], 146 * ECH / 2, q * ECH
