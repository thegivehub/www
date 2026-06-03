// Initialize the app with configuration
const givehub = {
  api: {
    baseUrl: 'https://api.thegivehub.com',
    version: 'v1',
    key: 'your-api-key'
  }
};

// Example 1: User Authentication
async function authenticateUser(email, password) {
  try {
    const response = await fetch(`${givehub.api.baseUrl}/auth/login`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        email,
        password
      })
    });

    const data = await response.json();
    if (data.success) {
      // Store tokens
      localStorage.setItem('accessToken', data.tokens.accessToken);
      localStorage.setItem('refreshToken', data.tokens.refreshToken);
      return data.user;
    }
    throw new Error(data.error);
  } catch (error) {
    console.error('Authentication failed:', error);
    throw error;
  }
}

// Usage Examples:

// Authentication
const loginUser = async () => {
  try {
    const user = await authenticateUser('user@example.com', 'password123');
    console.log('Logged in as:', user.username);
  } catch (error) {
    console.error('Login failed:', error);
  }
};

