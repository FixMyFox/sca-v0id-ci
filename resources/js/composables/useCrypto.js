import { ref } from 'vue';
import { generateKeyPair, encryptMessageAES } from '../utils/crypto';
import { useChatCryptoStore } from '../stores/chatCrypto';

export function useCrypto() {
    const cryptoStore = useChatCryptoStore();
    const initializeUserKeys = async () => {
        const keys = await generateKeyPair();
        localStorage.setItem('v0id_priv', JSON.stringify(keys.privateKeyJwk));
        await axios.post('/api/user/keys', { public_key: keys.publicKeyJwk });
    };
    const encryptMessage = async (room, text) => {
        const aesKey = cryptoStore.roomKeys[room.id];
        return await encryptMessageAES(text, aesKey);
    };

    return { initializeUserKeys, encryptMessage };
}