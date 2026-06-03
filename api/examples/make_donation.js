// Initialize the app with configuration
const givehub = {
  api: {
    baseUrl: 'https://api.thegivehub.com',
    version: 'v1',
    key: 'your-api-key'
  }
};

// Example 4: Process a Donation with Stellar
async function processDonation(campaignId, amount, currency) {
  try {
    const token = localStorage.getItem('accessToken');
    
    // First, get campaign Stellar address
    const campaignResponse = await fetch(`${givehub.api.baseUrl}/campaigns/${campaignId}`);
    const campaign = await campaignResponse.json();

    // Create donation record
    const donationResponse = await fetch(`${givehub.api.baseUrl}/donations`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
      },
      body: JSON.stringify({
        campaignId,
        amount: {
          value: amount,
          currency: currency
        },
        type: 'one-time'
      })
    });

    const donation = await donationResponse.json();
    return donation;
  } catch (error) {
    console.error('Donation failed:', error);
    throw error;
  }
}

// Process Donation
const doDonation = async (campaignId, amount, currency) => {
  try {
    const donation = await processDonation(campaignId, amount, currency);
    console.log('Donation processed:', donation.id);
  } catch (error) {
    console.error('Failed to create campaign:', error);
  }
};


