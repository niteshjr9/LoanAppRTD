/**
 * Loan App - EMI Calculator & Eligibility (single bundle)
 */
class EMICalculator {
  calculateEMI(principal, rate, tenure) {
    const r = rate / 12 / 100;
    const n = tenure;
    if (r === 0) return Math.round(principal / n);
    const emi = (principal * r * Math.pow(1 + r, n)) / (Math.pow(1 + r, n) - 1);
    return Math.round(emi);
  }
  calculateTotalAmount(emi, tenure) { return emi * tenure; }
  calculateTotalInterest(total, principal) { return total - principal; }
  getInterestRate(loanType) {
    const rates = { 'Home Loan': 8.5, 'Education Loan': 7.5, 'Personal Loan': 12.5, 'Car Loan': 9.5, 'Business Loan': 11.0 };
    return rates[loanType] || 10.0;
  }
  formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(amount);
  }
}

class LoanEligibilityChecker {
  constructor() {
    this.minCreditScore = 650;
    this.maxLoanToIncomeRatio = 0.6;
  }
  checkEligibility(annualIncome, loanAmount, employmentType, creditScore = null) {
    const maxLoanAmount = Math.round(annualIncome * this.maxLoanToIncomeRatio * 5);
    const results = { eligible: false, maxLoanAmount, reasons: [], suggestions: [] };
    if (creditScore !== null && creditScore < this.minCreditScore) {
      results.reasons.push(`Credit score (${creditScore}) below ${this.minCreditScore}`);
      results.suggestions.push('Improve credit score');
    }
    if (loanAmount > maxLoanAmount) {
      results.reasons.push(`Loan exceeds max eligible ${this.formatCurrency(maxLoanAmount)}`);
      results.suggestions.push(`Reduce to ${this.formatCurrency(maxLoanAmount)} or less`);
    }
    if (employmentType === 'Unemployed') {
      results.reasons.push('Employment required');
      results.suggestions.push('You need to be employed');
    }
    if (results.reasons.length === 0) results.eligible = true;
    else if (loanAmount <= maxLoanAmount && (creditScore === null || creditScore >= this.minCreditScore)) results.eligible = true;
    return results;
  }
  getCreditScoreCategory(score) {
    if (score >= 750) return { category: 'Excellent', color: 'success' };
    if (score >= 700) return { category: 'Good', color: 'info' };
    if (score >= 650) return { category: 'Fair', color: 'warning' };
    return { category: 'Poor', color: 'danger' };
  }
  formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(amount);
  }
  simulateCreditScore(employmentType, annualIncome) {
    let base = 600;
    if (employmentType === 'Salaried') base += 50;
    else if (employmentType === 'Business') base += 30;
    else if (employmentType === 'Self Employed') base += 20;
    if (annualIncome > 1000000) base += 50;
    else if (annualIncome > 500000) base += 30;
    else if (annualIncome > 300000) base += 10;
    const r = Math.floor(Math.random() * 50) - 25;
    return Math.min(850, Math.max(550, base + r));
  }
}
