// Initialize the app with configuration
const givehub = {
  api: {
    baseUrl: 'https://api.thegivehub.com',
    version: 'v1',
    key: 'your-api-key'
  }
};

// Example 2: Create a Campaign
async function createCampaign(campaignData) {
  try {
    const token = localStorage.getItem('accessToken');
    const response = await fetch(`${givehub.api.baseUrl}/campaigns`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
      },
      body: JSON.stringify({
        title: campaignData.title,
        description: campaignData.description,
        target_amount: campaignData.targetAmount,
        milestones: campaignData.milestones,
        category: campaignData.category
      })
    });

    const data = await response.json();
    return data;
  } catch (error) {
    console.error('Failed to create campaign:', error);
    throw error;
  }
}

// Create Campaign
const startCampaign = async () => {
  const campaignData = {
    title: 'Clean Water Project',
    description: 'Providing clean water access to remote communities',
    targetAmount: 50000,
    category: 'water',
    milestones: [
      {
        description: 'Phase 1: Site Survey',
        amount: 10000
      },
      {
        description: 'Phase 2: Well Construction',
        amount: 30000
      },
      {
        description: 'Phase 3: Distribution Network',
        amount: 10000
      }
    ]
  };

  try {
    const campaign = await createCampaign(campaignData);
    console.log('Campaign created:', campaign.id);
  } catch (error) {
    console.error('Failed to create campaign:', error);
  }
};


