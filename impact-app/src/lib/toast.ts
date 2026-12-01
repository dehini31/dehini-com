/** Petits messages en bas de l'écran (comme les « toasts » du site). Affichés par <Toaster />. */
export type ToastType = 'ok' | 'err' | 'info';
export type ToastMsg = { id: number; text: string; type: ToastType };

let seq = 0;
const listeners = new Set<(m: ToastMsg) => void>();

export function toast(text: string, type: ToastType = 'ok') {
  const m = { id: ++seq, text, type };
  listeners.forEach((f) => f(m));
}
export function onToast(f: (m: ToastMsg) => void) {
  listeners.add(f);
  return () => {
    listeners.delete(f);
  };
}
