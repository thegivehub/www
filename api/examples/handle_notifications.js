// Initialize the app with configuration
const givehub = {
  api: {
    baseUrl: 'https://api.thegivehub.com',
    version: 'v1',
    key: 'your-api-key'
  }
};

// Example 7: Handle Notifications
class NotificationHandler {
  constructor() {
    this.socket = null;
    this.callbacks = {};
  }

  connect(userId, token) {
    this.socket = new WebSocket(`${givehub.api.baseUrl.replace('http', 'ws')}/notifications`);
    
    this.socket.onopen = () => {
      this.socket.send(JSON.stringify({
        type: 'auth',
        token: token
      }));
    };

    this.socket.onmessage = (event) => {
      const notification = JSON.parse(event.data);
      if (this.callbacks[notification.type]) {
        this.callbacks[notification.type](notification);
      }
    };
  }

  on(eventType, callback) {
    this.callbacks[eventType] = callback;
  }
}

// Usage Examples:

// Handle Real-time Notifications
const initializeNotifications = (userId, token) => {
  const notifications = new NotificationHandler();
  
  notifications.on('donation_received', (notification) => {
    console.log('New donation received:', notification.amount);
    // Update UI or trigger other actions
  });

  notifications.on('milestone_completed', (notification) => {
    console.log('Milestone completed:', notification.milestone.description);
    // Update campaign progress
  });

  notifications.connect(userId, token);
};
