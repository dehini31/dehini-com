import AsyncStorage from '@react-native-async-storage/async-storage';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

/** Données ordinaires (réponses, langue, cache des questions) : AsyncStorage, en JSON. */
export async function readJSON<T>(key: string): Promise<T | null> {
  try {
    const raw = await AsyncStorage.getItem(key);
    return raw ? (JSON.parse(raw) as T) : null;
  } catch {
    return null;
  }
}
export async function writeJSON(key: string, value: unknown): Promise<void> {
  try {
    await AsyncStorage.setItem(key, JSON.stringify(value));
  } catch {
    // stockage plein ou indisponible : l'application continue en mémoire
  }
}

/**
 * Session du compte (jeton + CSRF) : dans le stockage chiffré du téléphone (Keychain / Keystore).
 * Sur le web (aperçu de développement seulement), SecureStore n'existe pas : AsyncStorage.
 */
const SESSION_KEY = 'impact.session';
export type Session = { token: string; csrf: string };

export async function readSession(): Promise<Session | null> {
  try {
    const raw = Platform.OS === 'web' ? await AsyncStorage.getItem(SESSION_KEY) : await SecureStore.getItemAsync(SESSION_KEY);
    const s = raw ? (JSON.parse(raw) as Session) : null;
    return s && typeof s.token === 'string' && typeof s.csrf === 'string' ? s : null;
  } catch {
    return null;
  }
}
export async function writeSession(s: Session | null): Promise<void> {
  try {
    if (Platform.OS === 'web') {
      if (s) await AsyncStorage.setItem(SESSION_KEY, JSON.stringify(s));
      else await AsyncStorage.removeItem(SESSION_KEY);
    } else if (s) await SecureStore.setItemAsync(SESSION_KEY, JSON.stringify(s));
    else await SecureStore.deleteItemAsync(SESSION_KEY);
  } catch {
    // rien de plus à faire : la session sera redemandée
  }
}
