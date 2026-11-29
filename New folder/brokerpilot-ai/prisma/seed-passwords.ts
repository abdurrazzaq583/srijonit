import { PrismaClient } from "@prisma/client";
import bcrypt from "bcryptjs";

const prisma = new PrismaClient();

async function main() {
  console.log("Seeding passwords for demo users...");

  const users = await prisma.user.findMany();
  
  for (const user of users) {
    const existing = await (prisma as any).userPassword.findUnique({
      where: { userId: user.id },
    });
    
    if (!existing) {
      const hash = await bcrypt.hash("demo123", 12);
      await (prisma as any).userPassword.create({
        data: {
          userId: user.id,
          passwordHash: hash,
        },
      });
      console.log(`  Password created for ${user.email}`);
    } else {
      console.log(`  Password already exists for ${user.email}`);
    }
  }

  console.log("Done!");
}

main()
  .catch(console.error)
  .finally(() => prisma.$disconnect());
