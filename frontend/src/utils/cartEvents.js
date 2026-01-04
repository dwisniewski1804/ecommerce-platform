// Cart Event System - Webhook-like mechanism for cart updates
class CartEventEmitter {
  constructor() {
    this.listeners = new Map();
  }

  on(event, callback) {
    if (!this.listeners.has(event)) {
      this.listeners.set(event, []);
    }
    this.listeners.get(event).push(callback);
  }

  off(event, callback) {
    if (!this.listeners.has(event)) return;
    const callbacks = this.listeners.get(event);
    const index = callbacks.indexOf(callback);
    if (index > -1) {
      callbacks.splice(index, 1);
    }
  }

  emit(event, data) {
    if (!this.listeners.has(event)) return;
    this.listeners.get(event).forEach(callback => {
      try {
        callback(data);
      } catch (error) {
        console.error('Error in cart event listener:', error);
      }
    });
  }
}

export const cartEvents = new CartEventEmitter();

// Event types
export const CART_EVENTS = {
  ITEM_ADDED: 'cart:item_added',
  ITEM_REMOVED: 'cart:item_removed',
  CART_CREATED: 'cart:created',
  CART_UPDATED: 'cart:updated',
};

