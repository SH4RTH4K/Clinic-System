import CatalogImportModal from '@/Components/CatalogImportModal';

export default function MedicineImportModal({ show, onClose }) {
    return (
        <CatalogImportModal
            show={show}
            onClose={onClose}
            title="Import Homeopathic Medicines (রেমেডি ইমপোর্ট)"
            subtitle="Import remedies from CSV or JSON catalog with RADAR taxonomy & duplicate controls"
            templateRoute={route('admin.medicines.import_template')}
            templateHelpText="Download the sample CSV template supporting Remedy Name, Abbreviation, Common Name, Kingdom, Family, Miasm, Thermal State, Keynotes & Relationships."
            importRoute={route('admin.medicines.import')}
            matchKeyLabel="Name + Potency"
            importLabel="Start Import (ইমপোর্ট শুরু করুন)"
        />
    );
}
