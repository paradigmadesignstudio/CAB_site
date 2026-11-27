import { Info } from "lucide-react";

interface DisclaimerProps {
  text: string;
}

export function Disclaimer({ text }: DisclaimerProps) {
  return (
    <aside
      className="mb-6 flex items-start gap-3 rounded-2xl border border-[#003B7A]/15 bg-white px-4 py-4 shadow-[0_10px_28px_-18px_rgba(0,59,122,0.45)] sm:px-5"
      role="note"
      aria-label="Responsabilidade do serviço"
    >
      <span className="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#003B7A] text-white">
        <Info className="h-4 w-4" aria-hidden />
      </span>
      <div>
        <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#003B7A]">
          Oficinas independentes
        </p>
        <p className="mt-1 text-sm font-medium leading-relaxed text-[#003B7A]/85">{text}</p>
      </div>
    </aside>
  );
}
