import { useState } from "react";
import { Link } from "@inertiajs/react";
import { ArrowRight, MapPin, Microscope } from "lucide-react";
import { motion, useReducedMotion } from "framer-motion";
import { useMediaQuery } from "@/hooks/useMediaQuery";
import type { LaboratoryCard } from "@/pages/academy/types";

interface LaboratoryCardProps {
  laboratory: LaboratoryCard;
  index?: number;
}

function placeLine(laboratory: LaboratoryCard): string {
  return [laboratory.city, laboratory.state, laboratory.country].filter(Boolean).join(", ");
}

export function LaboratoryCardView({ laboratory, index = 0 }: LaboratoryCardProps) {
  const reduceMotion = useReducedMotion();
  const isCoarsePointer = useMediaQuery("(pointer: coarse)");
  const light = reduceMotion || isCoarsePointer;
  const [logoFailed, setLogoFailed] = useState(false);
  const place = placeLine(laboratory);
  const showLogo = laboratory.logoUrl !== "" && !logoFailed;

  const card = (
    <article className="group flex h-full flex-col overflow-hidden rounded-[1.35rem] border-2 border-[#003B7A]/12 bg-white shadow-[0_12px_40px_-16px_rgba(0,59,122,0.2)] transition-all duration-300 hover:border-[#009739]/35 hover:shadow-[0_20px_50px_-18px_rgba(0,59,122,0.3)]">
      <div className="relative flex h-32 items-center justify-center border-b border-[#003B7A]/8 bg-[#FAFBFC] p-4">
        {showLogo ? (
          <img
            src={laboratory.logoUrl}
            alt=""
            loading="lazy"
            decoding="async"
            className="max-h-full max-w-full object-contain"
            onError={() => setLogoFailed(true)}
          />
        ) : (
          <div className="flex size-16 items-center justify-center rounded-2xl bg-[#003B7A] text-white shadow-[0_12px_28px_-16px_rgba(0,59,122,0.8)]">
            <Microscope className="size-7" />
          </div>
        )}
      </div>

      <div className="flex flex-1 flex-col p-5 sm:p-6">
        <div className="mb-3">
          <h3 className="line-clamp-2 text-base font-black tracking-tight text-[#003B7A] sm:text-lg">
            {laboratory.name}
          </h3>
          {laboratory.roleLabel !== "" && (
            <p className="mt-2 text-xs font-semibold leading-snug text-[#009739]">{laboratory.roleLabel}</p>
          )}
        </div>

        {laboratory.cambios.length > 0 && (
          <div className="mb-3 flex flex-wrap gap-1.5">
            {laboratory.cambios.map((cambio) => (
              <span
                key={cambio}
                className="rounded-full border border-[#003B7A]/10 bg-[#003B7A]/5 px-2.5 py-0.5 text-[10px] font-bold text-[#003B7A]/70"
              >
                {cambio}
              </span>
            ))}
          </div>
        )}

        {laboratory.summary !== "" && (
          <p className="mb-4 line-clamp-3 text-sm leading-relaxed text-[#003B7A]/65">
            {laboratory.summary}
          </p>
        )}

        <div className="mt-auto flex flex-col gap-4">
          {place !== "" && (
            <div className="flex items-center gap-2 text-sm text-[#003B7A]/55">
              <MapPin className="h-4 w-4 shrink-0 text-[#009739]" />
              <span>{place}</span>
            </div>
          )}

          <Link
            href={`/academia-cab/laboratorios/${encodeURIComponent(laboratory.slug)}`}
            className="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#003B7A] px-4 text-sm font-bold text-white shadow-[0_8px_24px_-10px_rgba(0,59,122,0.45)] transition-all hover:-translate-y-0.5 hover:bg-[#002B5A]"
          >
            Conhecer o laboratório
            <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
          </Link>
        </div>
      </div>
    </article>
  );

  if (light) {
    return card;
  }

  return (
    <motion.div
      initial={{ opacity: 0, y: 18 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      transition={{ delay: index * 0.05, duration: 0.45 }}
      className="h-full"
    >
      {card}
    </motion.div>
  );
}
