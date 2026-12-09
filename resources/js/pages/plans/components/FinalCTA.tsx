import { PremiumCTABand } from "@/pages/components/premium/PremiumCTABand";

interface FinalCTAProps {
  title: string;
  description: string;
  buttonText: string;
  /** Vem de CAB_PLANS_SIGNUP_URL; ausente quando a variável não está no .env. */
  link?: string;
}

export function FinalCTA({ link = "", ...props }: FinalCTAProps) {
  const isExternal =
    link.startsWith("http://") || link.startsWith("https://");

  return (
    <PremiumCTABand
      eyebrow="Assine"
      bandClassName="mt-16 sm:mt-20"
      centered={false}
      link={link}
      externalLink={isExternal}
      {...props}
    />
  );
}
