-- Add hidden column to formulas table if it doesn't exist
ALTER TABLE {prefix}rgcc_formulas ADD COLUMN IF NOT EXISTS hidden tinyint(1) NOT NULL DEFAULT '0';

-- Update existing formulas to be visible by default
UPDATE {prefix}rgcc_formulas SET hidden = 0 WHERE hidden IS NULL; 