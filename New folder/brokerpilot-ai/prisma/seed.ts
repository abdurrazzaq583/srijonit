import { PrismaClient } from "@prisma/client";

const prisma = new PrismaClient();

async function main() {
  const existingOrg = await prisma.organization.findFirst();
  if (existingOrg) {
    console.log("Database already seeded. Skipping.");
    return;
  }

  console.log("Seeding database...");

  // 1. Organization
  const org = await prisma.organization.create({
    data: {
      name: "Dubai Realty Group",
      slug: "dubai-realty-group",
      country: "AE",
      timezone: "Asia/Dubai",
      defaultCurrency: "AED",
      plan: "PRO",
      email: "info@dubairealtygroup.com",
      phone: "+971-4-123-4567",
      website: "https://dubairealtygroup.com",
      address: "DIFC Gate Village, Building 3, Dubai, UAE",
    },
  });
  console.log("✓ Organization created");

  // 2. Users
  const owner = await prisma.user.create({
    data: {
      name: "Ahmed Al-Rashid",
      email: "ahmed@demo.com",
      role: "OWNER",
      supabaseUserId: "demo-owner",
      isActive: true,
      organizationId: org.id,
      phone: "+971-50-111-2233",
      jobTitle: "CEO",
    },
  });

  const manager = await prisma.user.create({
    data: {
      name: "Sarah Johnson",
      email: "sarah@demo.com",
      role: "MANAGER",
      supabaseUserId: "demo-manager",
      isActive: true,
      organizationId: org.id,
      phone: "+971-50-222-3344",
      jobTitle: "Sales Manager",
    },
  });

  const agent1 = await prisma.user.create({
    data: {
      name: "Mohammed Khan",
      email: "mohammed@demo.com",
      role: "AGENT",
      supabaseUserId: "demo-agent-1",
      isActive: true,
      organizationId: org.id,
      phone: "+971-50-333-4455",
      jobTitle: "Senior Agent",
    },
  });

  const agent2 = await prisma.user.create({
    data: {
      name: "Lisa Chen",
      email: "lisa@demo.com",
      role: "AGENT",
      supabaseUserId: "demo-agent-2",
      isActive: true,
      organizationId: org.id,
      phone: "+971-50-444-5566",
      jobTitle: "Agent",
    },
  });
  console.log("✓ Users created");

  // 3. Leads
  const leadsData = [
    {
      name: "Ahmed Hassan",
      phone: "+971-55-100-0001",
      email: "ahmed.hassan@email.com",
      nationality: "Emirati",
      budget: 3500000,
      propertyType: "Apartment",
      bedrooms: 3,
      bathrooms: 3,
      location: "Dubai Marina",
      purpose: "buy",
      status: "NEW" as const,
      leadScore: "HOT" as const,
      source: "Website",
      assignedAgentId: agent1.id,
    },
    {
      name: "Maria Santos",
      phone: "+971-55-100-0002",
      email: "maria.santos@email.com",
      nationality: "Brazilian",
      budget: 1800000,
      propertyType: "Apartment",
      bedrooms: 2,
      bathrooms: 2,
      location: "Downtown",
      purpose: "buy",
      status: "CONTACTED" as const,
      leadScore: "WARM" as const,
      source: "Referral",
      assignedAgentId: agent2.id,
    },
    {
      name: "James Wilson",
      phone: "+971-55-100-0003",
      email: "james.wilson@email.com",
      nationality: "British",
      budget: 5000000,
      propertyType: "Penthouse",
      bedrooms: 4,
      bathrooms: 4,
      location: "Palm Jumeirah",
      purpose: "buy",
      status: "QUALIFIED" as const,
      leadScore: "HOT" as const,
      source: "Property Portal",
      assignedAgentId: agent1.id,
    },
    {
      name: "Fatima Al-Zahra",
      phone: "+971-55-100-0004",
      email: "fatima.alzahra@email.com",
      nationality: "Saudi",
      budget: 2200000,
      propertyType: "Villa",
      bedrooms: 4,
      bathrooms: 5,
      location: "Arabian Ranches",
      purpose: "buy",
      status: "VIEWING" as const,
      leadScore: "WARM" as const,
      source: "WhatsApp",
      assignedAgentId: agent2.id,
    },
    {
      name: "Raj Patel",
      phone: "+971-55-100-0005",
      email: "raj.patel@email.com",
      nationality: "Indian",
      budget: 850000,
      propertyType: "Studio",
      bedrooms: 0,
      bathrooms: 1,
      location: "Business Bay",
      purpose: "invest",
      status: "NEW" as const,
      leadScore: "COLD" as const,
      source: "Facebook",
      assignedAgentId: agent1.id,
    },
    {
      name: "Emma Thompson",
      phone: "+971-55-100-0006",
      email: "emma.thompson@email.com",
      nationality: "Australian",
      budget: 4200000,
      propertyType: "Apartment",
      bedrooms: 3,
      bathrooms: 3,
      location: "DIFC",
      purpose: "buy",
      status: "NEGOTIATION" as const,
      leadScore: "HOT" as const,
      source: "Instagram",
      assignedAgentId: agent2.id,
    },
    {
      name: "Omar Bin Laden",
      phone: "+971-55-100-0007",
      email: "omar.bl@email.com",
      nationality: "Qatari",
      budget: 7500000,
      propertyType: "Villa",
      bedrooms: 5,
      bathrooms: 6,
      location: "Palm Jumeirah",
      purpose: "buy",
      status: "QUALIFIED" as const,
      leadScore: "WARM" as const,
      source: "Referral",
      assignedAgentId: agent1.id,
    },
    {
      name: "Sofia Rodriguez",
      phone: "+971-55-100-0008",
      email: "sofia.rodriguez@email.com",
      nationality: "Spanish",
      budget: 1400000,
      propertyType: "Apartment",
      bedrooms: 2,
      bathrooms: 2,
      location: "JBR",
      purpose: "rent",
      status: "CONTACTED" as const,
      leadScore: "COLD" as const,
      source: "Website",
      assignedAgentId: agent2.id,
    },
    {
      name: "David Kim",
      phone: "+971-55-100-0009",
      email: "david.kim@email.com",
      nationality: "Korean",
      budget: 3000000,
      propertyType: "Apartment",
      bedrooms: 3,
      bathrooms: 2,
      location: "Dubai Hills",
      purpose: "buy",
      status: "NEW" as const,
      leadScore: "WARM" as const,
      source: "Property Portal",
      assignedAgentId: agent1.id,
    },
    {
      name: "Aisha Patel",
      phone: "+971-55-100-0010",
      email: "aisha.patel@email.com",
      nationality: "Indian",
      budget: 2700000,
      propertyType: "Townhouse",
      bedrooms: 3,
      bathrooms: 3,
      location: "Creek Harbour",
      purpose: "buy",
      status: "VIEWING" as const,
      leadScore: "HOT" as const,
      source: "WhatsApp",
      assignedAgentId: agent2.id,
    },
  ];

  const leads = [];
  for (const data of leadsData) {
    const lead = await prisma.lead.create({
      data: {
        ...data,
        budget: data.budget,
        organizationId: org.id,
        lastContactedAt: data.status !== "NEW" ? new Date() : null,
      },
    });
    leads.push(lead);
  }
  console.log("✓ Leads created");

  // 4. Clients (from first 5 leads)
  const clients = [];
  for (let i = 0; i < 5; i++) {
    const lead = leads[i];
    const client = await prisma.client.create({
      data: {
        name: lead.name,
        phone: lead.phone,
        email: lead.email,
        nationality: lead.nationality,
        type: "BUYER",
        leadId: lead.id,
        assignedAgentId: lead.assignedAgentId,
        organizationId: org.id,
      },
    });
    clients.push(client);

    await prisma.lead.update({
      where: { id: lead.id },
      data: { status: "CONVERTED" },
    });
  }
  console.log("✓ Clients created");

  // 5. Properties
  const propertiesData = [
    {
      title: "Marina Heights Tower",
      referenceNumber: "DRG-PROP-001",
      description:
        "Luxurious 3-bedroom apartment in Marina Heights with stunning marina views. Fully furnished with premium finishes.",
      community: "Dubai Marina",
      location: "Dubai Marina, Dubai",
      price: 3500000,
      propertyType: "Apartment",
      bedrooms: 3,
      bathrooms: 3,
      area: 2100,
      completionStatus: "READY" as const,
      furnishing: "Fully Furnished",
      developer: "Emaar Properties",
      isFeatured: true,
    },
    {
      title: "Downtown Views II",
      referenceNumber: "DRG-PROP-002",
      description:
        "Elegant 2-bedroom apartment in Downtown Views II with direct Burj Khalifa views. Modern design and premium amenities.",
      community: "Downtown Dubai",
      location: "Downtown Dubai, Dubai",
      price: 2400000,
      propertyType: "Apartment",
      bedrooms: 2,
      bathrooms: 2,
      area: 1450,
      completionStatus: "READY" as const,
      furnishing: "Semi Furnished",
      developer: "Emaar Properties",
      isFeatured: false,
    },
    {
      title: "JBR Beach Residence",
      referenceNumber: "DRG-PROP-003",
      description:
        "Stunning beachfront 2-bedroom apartment in JBR with direct beach access and sea views.",
      community: "Jumeirah Beach Residence",
      location: "JBR, Dubai",
      price: 2900000,
      propertyType: "Apartment",
      bedrooms: 2,
      bathrooms: 3,
      area: 1650,
      completionStatus: "READY" as const,
      furnishing: "Fully Furnished",
      developer: "Meraas",
      isFeatured: true,
    },
    {
      title: "Palm Tower",
      referenceNumber: "DRG-PROP-004",
      description:
        "Exclusive 4-bedroom penthouse at The Palm Tower with 360-degree views of the Palm and Dubai skyline.",
      community: "Palm Jumeirah",
      location: "Palm Jumeirah, Dubai",
      price: 8500000,
      propertyType: "Penthouse",
      bedrooms: 4,
      bathrooms: 5,
      area: 4200,
      completionStatus: "READY" as const,
      furnishing: "Fully Furnished",
      developer: "Nakheel",
      isFeatured: true,
    },
    {
      title: "Business Bay Tower",
      referenceNumber: "DRG-PROP-005",
      description:
        "Modern 1-bedroom apartment in Business Bay with canal views. Perfect for young professionals and investors.",
      community: "Business Bay",
      location: "Business Bay, Dubai",
      price: 1200000,
      propertyType: "Apartment",
      bedrooms: 1,
      bathrooms: 1,
      area: 780,
      completionStatus: "READY" as const,
      furnishing: "Unfurnished",
      developer: "Omniyat",
      isFeatured: false,
    },
    {
      title: "MBR City Villa",
      referenceNumber: "DRG-PROP-006",
      description:
        "Spacious 5-bedroom modern villa in Mohammed Bin Rashid City with private pool and garden.",
      community: "Mohammed Bin Rashid City",
      location: "MBR City, Dubai",
      price: 6500000,
      propertyType: "Villa",
      bedrooms: 5,
      bathrooms: 6,
      area: 5800,
      completionStatus: "OFF_PLAN" as const,
      furnishing: "Unfurnished",
      developer: "Binghatti",
      isFeatured: true,
    },
    {
      title: "DIFC Office",
      referenceNumber: "DRG-PROP-007",
      description:
        "Premium Grade A office space in DIFC Gate Village. Ideal for financial institutions and law firms.",
      community: "DIFC",
      location: "DIFC, Dubai",
      price: 4800000,
      propertyType: "Office",
      bedrooms: 0,
      bathrooms: 2,
      area: 2800,
      completionStatus: "READY" as const,
      furnishing: "Shell & Core",
      developer: "DIFC",
      isFeatured: false,
    },
    {
      title: "Dubai Hills Villa",
      referenceNumber: "DRG-PROP-008",
      description:
        "Elegant 4-bedroom villa in Dubai Hills Estate overlooking the golf course. Contemporary design with smart home features.",
      community: "Dubai Hills Estate",
      location: "Dubai Hills, Dubai",
      price: 5200000,
      propertyType: "Villa",
      bedrooms: 4,
      bathrooms: 5,
      area: 4100,
      completionStatus: "UNDER_CONSTRUCTION" as const,
      furnishing: "Unfurnished",
      developer: "Emaar Properties",
      isFeatured: true,
    },
  ];

  const properties = [];
  for (const data of propertiesData) {
    const property = await prisma.property.create({
      data: {
        ...data,
        currency: "AED",
        areaUnit: "sqft",
        status: "AVAILABLE",
        organizationId: org.id,
      },
    });
    properties.push(property);
  }
  console.log("✓ Properties created");

  // 6. Deals
  const dealsData = [
    {
      title: "Ahmed Hassan - Marina Heights Tower",
      value: 3500000,
      stage: "VIEWING" as const,
      probability: 50,
      clientId: clients[0].id,
      propertyId: properties[0].id,
      assignedAgentId: agent1.id,
      expectedCloseDate: new Date("2026-09-15"),
    },
    {
      title: "Maria Santos - Downtown Views II",
      value: 2400000,
      stage: "NEGOTIATION" as const,
      probability: 70,
      clientId: clients[1].id,
      propertyId: properties[1].id,
      assignedAgentId: agent2.id,
      expectedCloseDate: new Date("2026-08-30"),
    },
    {
      title: "James Wilson - Palm Tower Penthouse",
      value: 8500000,
      stage: "BOOKING" as const,
      probability: 90,
      clientId: clients[2].id,
      propertyId: properties[3].id,
      assignedAgentId: agent1.id,
      expectedCloseDate: new Date("2026-08-25"),
    },
    {
      title: "Fatima Al-Zahra - MBR City Villa",
      value: 6500000,
      stage: "CONTACTED" as const,
      probability: 20,
      clientId: clients[3].id,
      propertyId: properties[5].id,
      assignedAgentId: agent2.id,
      expectedCloseDate: new Date("2026-10-01"),
    },
    {
      title: "Emma Thompson - DIFC Office",
      value: 4800000,
      stage: "SOLD" as const,
      probability: 100,
      clientId: clients[4].id,
      propertyId: properties[6].id,
      assignedAgentId: agent2.id,
      closedDate: new Date("2026-08-01"),
      expectedCloseDate: new Date("2026-08-01"),
    },
    {
      title: "Omar Bin Laden - Palm Villa",
      value: 7500000,
      stage: "SOLD" as const,
      probability: 100,
      propertyId: properties[3].id,
      assignedAgentId: agent1.id,
      closedDate: new Date("2026-07-15"),
      expectedCloseDate: new Date("2026-07-15"),
    },
  ];

  const deals = [];
  for (const data of dealsData) {
    const deal = await prisma.deal.create({
      data: {
        ...data,
        currency: "AED",
        organizationId: org.id,
      },
    });
    deals.push(deal);
  }
  console.log("✓ Deals created");

  // 7. Tasks
  const now = new Date();
  const yesterday = new Date(now);
  yesterday.setDate(yesterday.getDate() - 1);
  const twoDaysAgo = new Date(now);
  twoDaysAgo.setDate(twoDaysAgo.getDate() - 2);
  const tomorrow = new Date(now);
  tomorrow.setDate(tomorrow.getDate() + 1);
  const nextWeek = new Date(now);
  nextWeek.setDate(nextWeek.getDate() + 7);
  const inThreeDays = new Date(now);
  inThreeDays.setDate(inThreeDays.getDate() + 3);

  const tasksData = [
    {
      title: "Follow up with Ahmed Hassan",
      description: "Call Ahmed to schedule a property viewing at Marina Heights Tower",
      type: "CALL" as const,
      status: "PENDING" as const,
      priority: "HIGH" as const,
      dueDate: tomorrow,
      dueTime: "10:00",
      leadId: leads[0].id,
      assignedToId: agent1.id,
      createdById: manager.id,
    },
    {
      title: "Send brochure to Maria Santos",
      description: "Email Downtown Views II brochure and payment plan details",
      type: "EMAIL" as const,
      status: "COMPLETED" as const,
      priority: "MEDIUM" as const,
      dueDate: yesterday,
      dueTime: "14:00",
      leadId: leads[1].id,
      assignedToId: agent2.id,
      createdById: manager.id,
    },
    {
      title: "WhatsApp James Wilson about booking",
      description: "Send booking confirmation and payment schedule for Palm Tower penthouse",
      type: "WHATSAPP" as const,
      status: "IN_PROGRESS" as const,
      priority: "URGENT" as const,
      dueDate: now,
      dueTime: "11:00",
      leadId: leads[2].id,
      assignedToId: agent1.id,
      createdById: owner.id,
    },
    {
      title: "Viewing at MBR City Villa",
      description: "Property viewing for Fatima Al-Zahra at MBR City Villa",
      type: "VIEWING" as const,
      status: "PENDING" as const,
      priority: "HIGH" as const,
      dueDate: nextWeek,
      dueTime: "16:00",
      leadId: leads[3].id,
      assignedToId: agent2.id,
      createdById: manager.id,
    },
    {
      title: "Follow up on Raj Patel inquiry",
      description: "Check if Raj is still interested in Business Bay studio",
      type: "FOLLOW_UP" as const,
      status: "PENDING" as const,
      priority: "LOW" as const,
      dueDate: twoDaysAgo,
      dueTime: "09:00",
      leadId: leads[4].id,
      assignedToId: agent1.id,
      createdById: manager.id,
    },
    {
      title: "Send contract to Emma Thompson",
      description: "DIFC Office purchase agreement ready for review",
      type: "EMAIL" as const,
      status: "COMPLETED" as const,
      priority: "HIGH" as const,
      dueDate: new Date("2026-07-28"),
      dueTime: "10:00",
      clientId: clients[4].id,
      dealId: deals[4].id,
      assignedToId: agent2.id,
      createdById: owner.id,
    },
    {
      title: "Welcome call for Omar Bin Laden",
      description: "Congratulate on Palm villa purchase and schedule handover",
      type: "CALL" as const,
      status: "COMPLETED" as const,
      priority: "MEDIUM" as const,
      dueDate: new Date("2026-07-16"),
      dueTime: "11:00",
      dealId: deals[5].id,
      assignedToId: agent1.id,
      createdById: owner.id,
    },
    {
      title: "Property tour for Aisha Patel",
      description: "Show Dubai Hills villa and Creek Harbour properties",
      type: "VIEWING" as const,
      status: "IN_PROGRESS" as const,
      priority: "HIGH" as const,
      dueDate: inThreeDays,
      dueTime: "15:00",
      leadId: leads[9].id,
      assignedToId: agent2.id,
      createdById: manager.id,
    },
  ];

  for (const data of tasksData) {
    await prisma.task.create({
      data: {
        ...data,
        organizationId: org.id,
      },
    });
  }
  console.log("✓ Tasks created");

  // 8. Commissions (for SOLD deals)
  const commissionRate = 2;

  const commission1Value = Number(deals[4].value);
  const commission1Amount = commission1Value * (commissionRate / 100);

  await prisma.commission.create({
    data: {
      dealId: deals[4].id,
      agentId: agent2.id,
      organizationId: org.id,
      propertyPrice: commission1Value,
      commissionPercentage: commissionRate,
      commissionAmount: commission1Amount,
      agentShare: commission1Amount * 0.6,
      companyShare: commission1Amount * 0.4,
      currency: "AED",
      status: "PAID",
      paidAt: new Date("2026-08-05"),
    },
  });

  const commission2Value = Number(deals[5].value);
  const commission2Amount = commission2Value * (commissionRate / 100);

  await prisma.commission.create({
    data: {
      dealId: deals[5].id,
      agentId: agent1.id,
      organizationId: org.id,
      propertyPrice: commission2Value,
      commissionPercentage: commissionRate,
      commissionAmount: commission2Amount,
      agentShare: commission2Amount * 0.6,
      companyShare: commission2Amount * 0.4,
      currency: "AED",
      status: "PENDING",
    },
  });
  console.log("✓ Commissions created");

  // 9. Messages
  const messagesData = [
    {
      type: "WHATSAPP" as const,
      to: "+971-55-100-0001",
      content:
        "Hello Ahmed! Thank you for your interest in Marina Heights Tower. I'd love to schedule a viewing for you. Are you available this weekend?",
      status: "DELIVERED" as const,
      direction: "OUTBOUND" as const,
      relatedLeadId: leads[0].id,
      senderId: agent1.id,
    },
    {
      type: "EMAIL" as const,
      to: "maria.santos@email.com",
      subject: "Downtown Views II - Property Details & Payment Plan",
      content:
        "Dear Maria, Please find attached the brochure for Downtown Views II. The starting price is AED 2,400,000 with a flexible 70/30 payment plan. Let me know if you have any questions.",
      status: "READ" as const,
      direction: "OUTBOUND" as const,
      relatedLeadId: leads[1].id,
      senderId: agent2.id,
    },
    {
      type: "WHATSAPP" as const,
      to: "+971-55-100-0003",
      content:
        "Great news James! The Palm Tower penthouse is still available. I can arrange an exclusive viewing for you. When would suit you best?",
      status: "SENT" as const,
      direction: "OUTBOUND" as const,
      relatedLeadId: leads[2].id,
      senderId: agent1.id,
    },
    {
      type: "WHATSAPP" as const,
      to: "+971-55-100-0006",
      content:
        "Hi Emma, just confirming the DIFC office viewing for tomorrow at 2 PM. The seller has confirmed they will be available for the negotiation as well. See you there!",
      status: "READ" as const,
      direction: "OUTBOUND" as const,
      relatedLeadId: leads[5].id,
      senderId: agent2.id,
    },
    {
      type: "EMAIL" as const,
      to: "raj.patel@email.com",
      subject: "Business Bay Investment Opportunity",
      content:
        "Dear Raj, I wanted to follow up on your inquiry about investment properties in Business Bay. We have some excellent options starting from AED 850,000 with guaranteed rental yields of 7-8%. Would you like to schedule a call to discuss further?",
      status: "DELIVERED" as const,
      direction: "OUTBOUND" as const,
      relatedLeadId: leads[4].id,
      senderId: agent1.id,
    },
  ];

  for (const data of messagesData) {
    await prisma.message.create({
      data: {
        ...data,
        organizationId: org.id,
      },
    });
  }
  console.log("✓ Messages created");

  // 10. Audit Logs
  const auditLogsData = [
    { action: "CREATE", entity: "Organization", entityId: org.id },
    { action: "CREATE", entity: "User", entityId: owner.id },
    { action: "CREATE", entity: "User", entityId: manager.id },
    { action: "CREATE", entity: "User", entityId: agent1.id },
    { action: "CREATE", entity: "User", entityId: agent2.id },
    { action: "CREATE", entity: "Lead", entityId: leads[0].id },
    { action: "CREATE", entity: "Lead", entityId: leads[1].id },
    { action: "UPDATE", entity: "Lead", entityId: leads[0].id },
    { action: "CREATE", entity: "Deal", entityId: deals[0].id },
    { action: "CREATE", entity: "Property", entityId: properties[0].id },
  ];

  for (const data of auditLogsData) {
    await prisma.auditLog.create({
      data: {
        ...data,
        userId: owner.id,
        organizationId: org.id,
        newData: { seeded: true },
      },
    });
  }
  console.log("✓ Audit logs created");

  console.log("\n🎉 Database seeded successfully!");
}

main()
  .catch((e) => {
    console.error("Error seeding database:", e);
    process.exit(1);
  })
  .finally(async () => {
    await prisma.$disconnect();
  });
