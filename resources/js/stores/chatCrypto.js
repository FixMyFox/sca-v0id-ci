import { defineStore } from 'pinia';
import { decryptRoomKey } from '../utils/crypto';

const nonReactiveKeysMap = {};

export const useChatCryptoStore = defineStore('crypto', {
    state: () => ({}),
    actions: {
        async loadRoomKey(room) {
            if (nonReactiveKeysMap[room.id]) return;

            const privKeyRaw = localStorage.getItem('v0id_priv');
            if (!privKeyRaw) {
                console.error("Приватный ключ не найден в localStorage");
                return;
            }
            const privateKeyJwk = JSON.parse(privKeyRaw);

            const aesKey = await decryptRoomKey(room.encrypted_room_key, privateKeyJwk);
            
            nonReactiveKeysMap[room.id] = aesKey;
            
            console.log("> SYS: Ключ AES успешно загружен в память");
        },

        getAesKey(roomId) {
            return nonReactiveKeysMap[roomId];
        }
    }
});