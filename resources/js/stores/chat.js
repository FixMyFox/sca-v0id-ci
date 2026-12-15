import { defineStore } from 'pinia';
import axios from 'axios';

export const useChatStore = defineStore('chat', {
    state: () => ({
        rooms: [],
        activeRoom: null,
        messages: [],
        isUploading: false,
        uploadProgress: 0,
        decryptedMessages: {},
    }),
    actions: {
        async fetchRooms() {
            const response = await axios.get('/api/rooms');
            this.rooms = response.data;
        },

        setDecryptedText(msgId, text) {
            this.decryptedMessages[msgId] = text;
        },

        async createRoom(name, type = 'public', encryptedKey = null) {
            const payload = { name, type };
            if (encryptedKey) {
                payload.encrypted_room_key = encryptedKey;
            }
    
            const response = await axios.post('/api/rooms', payload);
            this.rooms.unshift(response.data);
            return response.data;
        },
        clearCache() {
        this.decryptedMessages = {};
        },

        async deleteRoom(roomId) {
            try {
                await axios.delete(`/api/rooms/${roomId}`);
                this.rooms = this.rooms.filter(r => r.id !== roomId);
                if (this.activeRoom && this.activeRoom.id === roomId) {
                    this.activeRoom = null;
                    this.messages = [];
                }
            } catch (error) {
                console.error('Ошибка удаления комнаты:', error);
                throw error;
            }
        },

        // вход по коду
        async joinRoomByCode(code) {
            const response = await axios.post('/api/rooms/join', { code });
            if (!this.rooms.find(r => r.id === response.data.id)) {
                this.rooms.unshift(response.data);
            }
            return response.data;
        },

        // обновление комнаты
        async updateRoom(roomId, formData) {
            this.uploadProgress = 0; // Обнуляем перед стартом
            this.isUploading = true;

            try {
                const response = await axios.post(`/api/rooms/${roomId}/update`, formData, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                    // отслеживаем загрузку в реальном времени
                    onUploadProgress: (progressEvent) => {
                        const percentCompleted = Math.round((progressEvent.loaded * 100) / progressEvent.total);
                        this.uploadProgress = percentCompleted;
                    }
                });

                if (this.activeRoom && this.activeRoom.id === roomId) {
                    this.activeRoom = { ...this.activeRoom, ...response.data };
                }

                const index = this.rooms.findIndex(r => r.id === roomId);
                if (index !== -1) {
                    this.rooms[index] = { ...this.rooms[index], ...response.data };
                }
            } finally {
                setTimeout(() => {
                    this.uploadProgress = 0;
                    this.isUploading = false;
                }, 1000);
            }
        },

        // сброс инвайт-кода
        async regenerateCode(roomId) {
            const response = await axios.post(`/api/rooms/${roomId}/regenerate-code`);
            if (this.activeRoom && this.activeRoom.id === roomId) {
                this.activeRoom.invite_code = response.data.invite_code;
            }
        },

        async selectRoom(room) {
            if (this.activeRoom) {
                window.Echo.leave(`room.${this.activeRoom.id}`);
            }
            this.activeRoom = room;
            this.messages = []; 
            this.clearCache();
            
            const response = await axios.get(`/api/rooms/${room.id}`);
            
            this.activeRoom = response.data; 
            this.messages = response.data.messages;

            Echo.private(`room.${room.id}`)
                .listen('MessageSent', (event) => {
                    const newMsg = event.message;
                    const exists = this.messages.some(msg => String(msg.id) === String(newMsg.id));
                    if (!exists) {
                        this.messages.push(newMsg);
                        setTimeout(() => this.scrollToBottom(), 100);
                    }
                });
                
            setTimeout(() => this.scrollToBottom(), 100);
        },
        async sendMessage(payload, file = null) {
            if (!this.activeRoom) return;

            const formData = new FormData();

            if (payload.ciphertext) {
                formData.append('ciphertext', payload.ciphertext);
                formData.append('iv', payload.iv);
            } else if (payload.body) {
                formData.append('body', payload.body);
            }
            if (file) {
                formData.append('file', file);
                this.isUploading = true;
            }

            try {
                const response = await axios.post(`/api/rooms/${this.activeRoom.id}/messages`, formData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                });
                
                // проверяем, не опередил ли нас WebSocket
                const exists = this.messages.some(msg => String(msg.id) === String(response.data.id));
                
                if (!exists) {
                    this.messages.push(response.data);
                    this.scrollToBottom();
                }
            } finally {
                this.isUploading = false;
            }
        },

        scrollToBottom() {
            const container = document.getElementById('chat-container');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }
    }
});